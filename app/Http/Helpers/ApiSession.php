<?php

namespace App\Http\Helpers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Continuidad de la sesión API (JWT de 15 min + refresh token rotativo).
 *
 * - Los tokens viven exclusivamente en la sesión del servidor Laravel: nunca en props
 *   Inertia, HTML, cookies propias, localStorage ni logs.
 * - La concurrencia entre solicitudes de una misma sesión se resuelve con el bloqueo de
 *   sesión de Laravel (config/session.php 'block'): cada solicitud lee y guarda la sesión
 *   bajo un lock, por lo que dos solicitudes nunca consumen el mismo refresh token.
 * - Nada en esta clase registra tokens, cuerpos de respuesta ni identificadores sensibles.
 */
final class ApiSession
{
    public const ACCESS = 'api_token';

    public const REFRESH = 'api_refresh_token';

    public const EXPIRES = 'api_token_expires_at';

    /** Atributo de la solicitud (no de la sesión) que marca la sesión API como irrecuperable. */
    public const INVALID_ATTRIBUTE = 'api_session_invalidated';

    /** Renovar cuando falten estos segundos o menos (desfase de reloj y latencia). */
    public const REFRESH_LEEWAY_SECONDS = 60;

    public const EXPIRED_MESSAGE = 'Tu sesión expiró. Iniciá sesión nuevamente.';

    public const REFRESHED = 'refreshed';

    public const REJECTED = 'rejected';

    public const UNAVAILABLE = 'unavailable';

    /** Claves de sesión que esta clase administra. */
    public static function keys(): array
    {
        return [self::ACCESS, self::REFRESH, self::EXPIRES];
    }

    public static function store(string $accessToken, ?string $refreshToken): void
    {
        $session = session();
        $session->put(self::ACCESS, $accessToken);

        if ($refreshToken !== null) {
            $session->put(self::REFRESH, $refreshToken);
        } else {
            $session->forget(self::REFRESH);
        }

        $expiresAt = self::expirationOf($accessToken);
        if ($expiresAt !== null) {
            $session->put(self::EXPIRES, $expiresAt);
        } else {
            $session->forget(self::EXPIRES);
        }
    }

    public static function forget(): void
    {
        session()->forget(self::keys());
    }

    public static function accessToken(): ?string
    {
        $token = session(self::ACCESS);

        return is_string($token) && $token !== '' ? $token : null;
    }

    public static function hasRefreshToken(): bool
    {
        $token = session(self::REFRESH);

        return is_string($token) && $token !== '';
    }

    /** true si el vencimiento es conocido y está dentro del margen de renovación. */
    public static function expiresSoon(): bool
    {
        $expiresAt = session(self::EXPIRES);

        return is_int($expiresAt)
            && ($expiresAt - now()->getTimestamp()) <= self::REFRESH_LEEWAY_SECONDS;
    }

    /**
     * Lee `exp` del JWT SIN verificar la firma: solo sirve para programar la renovación.
     * La autoridad sigue siendo la API, que verifica firma, vencimiento y authz_version.
     */
    public static function expirationOf(string $jwt): ?int
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3 || $parts[1] === '') {
            return null;
        }

        $segment = strtr($parts[1], '-_', '+/');
        $segment .= str_repeat('=', (4 - strlen($segment) % 4) % 4);
        $json = base64_decode($segment, true);
        if ($json === false) {
            return null;
        }

        $payload = json_decode($json, true);
        $exp = is_array($payload) ? ($payload['exp'] ?? null) : null;

        return is_int($exp) && $exp > 0 ? $exp : null;
    }

    /**
     * Rota el par de tokens contra /auth/refresh.
     *
     * REFRESHED: nuevo par guardado. REJECTED: no hay refresh token o la API lo rechazó
     * (vencido, revocado, cuenta suspendida, contraseña cambiada) => sesión irrecuperable.
     * UNAVAILABLE: API inaccesible, 5xx o 429 => no se invalida la sesión.
     */
    public static function refresh(): string
    {
        $refreshToken = session(self::REFRESH);
        if (! is_string($refreshToken) || $refreshToken === '') {
            return self::REJECTED;
        }

        try {
            $response = Http::baseUrl(config('services.api_seguro.url'))
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(10)
                ->post('/auth/refresh', ['refresh_token' => $refreshToken]);
        } catch (ConnectionException) {
            Log::warning('Sesión API: no se pudo contactar la API para renovar la sesión.');

            return self::UNAVAILABLE;
        }

        if ($response->serverError()) {
            Log::warning('Sesión API: la API no pudo renovar la sesión.', ['status' => $response->status()]);

            return self::UNAVAILABLE;
        }

        // 429 = límite de solicitudes de la API, no un rechazo del token: se conserva la sesión.
        if ($response->status() === 429) {
            Log::warning('Sesión API: la API limitó la renovación; se conserva la sesión.');

            return self::UNAVAILABLE;
        }

        if (! $response->successful()) {
            Log::info('Sesión API: renovación rechazada por la API.', ['status' => $response->status()]);

            return self::REJECTED;
        }

        $data = $response->json();
        $accessToken = is_array($data) ? ($data['access_token'] ?? null) : null;
        $newRefreshToken = is_array($data) ? ($data['refresh_token'] ?? null) : null;

        if (! self::isNonEmptyString($accessToken) || ! self::isNonEmptyString($newRefreshToken)) {
            Log::error('Sesión API: respuesta de renovación incompleta o inválida.');

            return self::REJECTED;
        }

        self::store($accessToken, $newRefreshToken);

        return self::REFRESHED;
    }

    /** Descarta los tokens y marca la solicitud para que el middleware cierre la sesión Laravel. */
    public static function markInvalid(): void
    {
        self::forget();
        request()->attributes->set(self::INVALID_ATTRIBUTE, true);
    }

    public static function isMarkedInvalid(Request $request): bool
    {
        return $request->attributes->get(self::INVALID_ATTRIBUTE) === true;
    }

    /**
     * Revoca el refresh token en la API durante el logout. Nunca impide el logout local:
     * cualquier error se registra sin datos sensibles y se ignora.
     */
    public static function revokeRemote(): void
    {
        if (! self::hasRefreshToken()) {
            return;
        }

        try {
            if (self::accessToken() === null || self::expiresSoon()) {
                if (self::refresh() !== self::REFRESHED) {
                    return;
                }
            }

            $response = Http::baseUrl(config('services.api_seguro.url'))
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(10)
                ->withToken((string) self::accessToken())
                ->post('/auth/logout', ['refresh_token' => session(self::REFRESH)]);

            if (! $response->successful()) {
                Log::warning('Sesión API: la API no confirmó la revocación en el logout.', ['status' => $response->status()]);
            }
        } catch (Throwable $e) {
            Log::warning('Sesión API: no se pudo revocar la sesión en la API durante el logout.', [
                'exception' => get_class($e),
            ]);
        }
    }

    private static function isNonEmptyString(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }
}
