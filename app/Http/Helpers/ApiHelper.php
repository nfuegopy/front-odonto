<?php

namespace App\Http\Helpers;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;

/**
 * Clase Helper para centralizar todas las llamadas a la API de Seguros (NestJS).
 */
class ApiHelper
{
    /**
     * C1 (rendimiento QA) — Límites de espera explícitos. Sin ellos Laravel espera hasta
     * 30 s por llamada y la sesión queda bloqueada (SESSION_BLOCK) todo ese tiempo.
     * Peor caso medido en QA: ~2,9 s por llamada. Una falla de red o timeout llega a los
     * controladores como ConnectionException (mensaje controlado, sin detalle interno).
     * Nunca se reintenta automáticamente una escritura.
     */
    public const CONNECT_TIMEOUT_SECONDS = 5;

    /** Lecturas (GET/HEAD). */
    public const READ_TIMEOUT_SECONDS = 10;

    /** Escrituras (POST/PUT/PATCH/DELETE): más margen; por debajo del lock de sesión (35 s). */
    public const WRITE_TIMEOUT_SECONDS = 20;

    /**
     * Prepara una instancia base del cliente HTTP.
     * Configura la URL base, cabeceras comunes, límites de espera y el manejo de errores.
     */
    private static function client(bool $write = false): PendingRequest
    {
        return Http::baseUrl(config('services.api_seguro.url'))
                      ->acceptJson()
                      ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                      ->timeout($write ? self::WRITE_TIMEOUT_SECONDS : self::READ_TIMEOUT_SECONDS)
                      // Lanza una excepción automáticamente si la API responde con un error 4xx o 5xx.
                      // Esto simplifica el manejo de errores en los controladores.
                      ->throw();
    }

    private static function isWrite(string $method): bool
    {
        return ! in_array(strtoupper($method), ['GET', 'HEAD'], true);
    }

    /**
     * Prepara un cliente HTTP que incluye la X-API-KEY para endpoints protegidos.
     * Ideal para operaciones de sistema o de back-office.
     *
     * @return \Illuminate\Http\Client\PendingRequest
     */
    private static function clientWithApiKey(bool $write = false): PendingRequest
    {
        return self::client($write)->withHeaders([
            'X-API-KEY' => config('services.api_seguro.key'),
        ]);
    }

    /**
     * Ejecuta una llamada autenticada (JWT de la sesión) con continuidad de sesión:
     *
     * - 401: renueva el par de tokens una sola vez (ApiSession::refresh).
     *   * GET (idempotente): reintenta la solicitud original una única vez con el token nuevo.
     *   * POST/PATCH/DELETE: NO se repiten; la sesión queda renovada y se propaga el error
     *     para que el usuario reenvíe la operación de forma consciente.
     *   * Renovación rechazada: se marca la sesión como irrecuperable (el middleware
     *     EnsureApiSession cierra la sesión Laravel y redirige al login).
     *   * API inaccesible durante la renovación: no se invalida la sesión.
     * - 403 u otros errores: se propagan sin renovar.
     *
     * @param  callable(PendingRequest): Response  $call
     */
    private static function sendAsUser(string $method, callable $call, ?int $clinicId = null): Response
    {
        $usedToken = (string) ApiSession::accessToken();
        // V1-7 (B3): la clínica elegida viaja en X-Clinic-Id; la API la revalida siempre.
        $clinicId ??= ClinicContext::id();
        $call = $clinicId === null
            ? $call
            : fn (PendingRequest $client) => $call($client->withHeaders(['X-Clinic-Id' => (string) $clinicId]));

        try {
            return $call(self::client(self::isWrite($method))->withToken($usedToken));
        } catch (RequestException $e) {
            if ($e->response?->status() === 403) {
                // C2: la API es la autoridad; un 403 de acceso a la clínica la quita de la sesión al instante.
                ClinicContext::handleForbidden($clinicId, self::errorCode($e));
            }
            if ($e->response?->status() !== 401) {
                throw $e;
            }

            $idempotent = in_array(strtoupper($method), ['GET', 'HEAD'], true);
            $current = ApiSession::accessToken();

            // Otra llamada de esta misma solicitud ya renovó el token.
            if ($current !== null && $current !== $usedToken) {
                if (! $idempotent) {
                    throw $e;
                }

                return self::retryOnce($call, $current, $clinicId);
            }

            $result = ApiSession::refresh();

            if ($result === ApiSession::REJECTED) {
                ApiSession::markInvalid();
                throw $e;
            }

            if ($result === ApiSession::UNAVAILABLE || ! $idempotent) {
                throw $e;
            }

            return self::retryOnce($call, (string) ApiSession::accessToken(), $clinicId);
        }
    }

    private static function errorCode(RequestException $e): ?string
    {
        try {
            $code = $e->response?->json('code');
        } catch (\Throwable) {
            return null;
        }

        return is_string($code) ? $code : null;
    }

    /**
     * Único reintento; un nuevo 401 con un token recién emitido invalida la sesión.
     * Solo se usa para lecturas idempotentes (GET/HEAD): las escrituras nunca se repiten.
     */
    private static function retryOnce(callable $call, string $token, ?int $clinicId = null): Response
    {
        try {
            return $call(self::client()->withToken($token));
        } catch (RequestException $e) {
            if ($e->response?->status() === 401) {
                ApiSession::markInvalid();
            }
            if ($e->response?->status() === 403) {
                ClinicContext::handleForbidden($clinicId, self::errorCode($e));
            }
            throw $e;
        }
    }


    // --- MÉTODOS PÚBLICOS (SIN AUTENTICACIÓN) ---

    /**
     * Realiza el login de un usuario contra la API.
     * No requiere API Key.
     *
     * @param string $email
     * @param string $password
     * @return \Illuminate\Http\Client\Response
     */
    public static function login(string $email, string $password): Response
    {
        return self::client(true)->post('/auth/login', [
            'email' => $email,
            'password' => $password,
        ]);
    }

    /**
     * Perfil del usuario con un access token recién emitido (antes de guardarlo en sesión).
     * Incluye `platform_roles` (V1-7a), leídos por la API desde su base.
     */
    /**
     * V1-7 — Contexto efectivo de una clínica concreta (GET /clinic/context), con el JWT
     * de la sesión y el encabezado de ESA clínica (no el de la selección actual).
     */
    public static function clinicContext(int $clinicId): Response
    {
        return self::sendAsUser('GET', fn (PendingRequest $client) => $client->get('clinic/context'), $clinicId);
    }

    /** V1-7 — Membresías activas propias (GET /auth/memberships) con el JWT de la sesión. */
    public static function memberships(): Response
    {
        return self::sendAsUser('GET', fn (PendingRequest $client) => $client->get('auth/memberships'));
    }

    public static function meWithToken(string $accessToken): Response
    {
        return self::client()->withToken($accessToken)->get('/auth/me');
    }

    /**
     * V1-2a: activa una cuenta pendiente (verifica correo y define la contraseña).
     * El token nunca se registra ni se devuelve al navegador.
     */
    public static function activateAccount(string $token, string $password, string $confirmation): Response
    {
        return self::client(true)->post('/auth/account/activate', [
            'token' => $token,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ]);
    }

    /**
     * Recuperación de contraseña (contrato OD-007): la API responde siempre igual,
     * exista o no la cuenta, y envía el código por correo. No se registra el correo.
     */
    public static function forgotPassword(string $email): Response
    {
        return self::client(true)->post('/auth/forgot-password', ['email' => $email]);
    }

    /**
     * Fija la contraseña nueva con el código recibido por correo. El código y la
     * contraseña nunca se registran ni se devuelven al navegador.
     */
    public static function resetPassword(string $code, string $newPassword): Response
    {
        return self::client(true)->post('/auth/reset-password', [
            'token' => $code,
            'nueva_password' => $newPassword,
        ]);
    }

    /**
     * INV-2: vista previa pública de una invitación (no la consume).
     */
    public static function previewInvitation(string $token): Response
    {
        return self::client(true)->post('/auth/invitations/preview', ['token' => $token]);
    }

    /**
     * INV-2: acepta una invitación. Con $accessToken (sesión del panel) acepta una cuenta
     * existente; sin él, activa una cuenta nueva con la contraseña indicada.
     */
    public static function acceptInvitation(string $token, ?string $password, ?string $confirmation, ?string $accessToken): Response
    {
        $client = self::client(true);
        if ($accessToken !== null && $accessToken !== '') {
            $client = $client->withToken($accessToken);
        }
        $body = ['token' => $token];
        if ($password !== null && $password !== '') {
            $body['password'] = $password;
            $body['password_confirmation'] = (string) $confirmation;
        }

        return $client->post('/auth/invitations/accept', $body);
    }

    /**
     * Registra un nuevo usuario en la API.
     * No requiere API Key.
     *
     * @param array $userData
     * @return \Illuminate\Http\Client\Response
     */
    public static function register(array $userData): Response
    {
        // El endpoint /auth/register espera una estructura de datos específica.
        return self::client(true)->post('/auth/register', $userData);
    }


    // --- MÉTODOS DE LECTURA (GET) ---

    /**
     * Obtiene una lista de recursos.
     * Por defecto, usa la API Key.
     *
     * @param string $endpoint
     * @param array $query
     * @return \Illuminate\Http\Client\Response
     */
    public static function getAll(string $endpoint, array $query = []): Response
    {
        return self::clientWithApiKey()->get($endpoint, $query);
    }

    /**
     * Obtiene un recurso específico por su ID.
     * Por defecto, usa la API Key.
     *
     * @param string $endpoint
     * @param int|string $id
     * @return \Illuminate\Http\Client\Response
     */
    public static function getById(string $endpoint, $id): Response
    {
        return self::clientWithApiKey()->get("{$endpoint}/{$id}");
    }


    // --- MÉTODOS DE ESCRITURA (POST, PATCH, DELETE) ---

    /**
     * Crea un nuevo recurso.
     * Por defecto, usa la API Key.
     *
     * @param string $endpoint
     * @param array $data
     * @return \Illuminate\Http\Client\Response
     */
    public static function create(string $endpoint, array $data): Response
    {
        return self::clientWithApiKey(true)->post($endpoint, $data);
    }

    /**
     * Crea multiples recursos nuevos.
     * Por defecto, usa la API Key.
     *
     * @param string $endpoint
     * @param array $data
     * @return \Illuminate\Http\Client\Response
     */
    public static function createMassive(string $endpoint, array $data): Response
    {
        return self::clientWithApiKey(true)->post("{$endpoint}/masivo", $data);
    }

    /**
     * Actualiza un recurso existente.
     * Por defecto, usa la API Key.
     *
     * @param string $endpoint
     * @param int|string $id
     * @param array $data
     * @return \Illuminate\Http\Client\Response
     */
    public static function update(string $endpoint, $id, array $data): Response
    {
        return self::clientWithApiKey(true)->patch("{$endpoint}/{$id}", $data);
    }

    /**
     * Elimina un recurso.
     * Por defecto, usa la API Key.
     *
     * @param string $endpoint
     * @param int|string $id
     * @return \Illuminate\Http\Client\Response
     */
    public static function delete(string $endpoint, $id): Response
    {
        return self::clientWithApiKey(true)->delete("{$endpoint}/{$id}");
    }


    // --- MÉTODOS AUTENTICADOS (COMO USUARIO) ---

    /**
     * Obtiene recursos que requieren autenticación de usuario (JWT).
     *
     * @param string $endpoint
     * @param array $query
     * @return \Illuminate\Http\Client\Response
     */
    public static function getAsUser(string $endpoint, array $query = []): Response
    {
        return self::sendAsUser('GET', fn (PendingRequest $client) => $client->get($endpoint, $query));
    }

    /**
     * Crea un recurso en nombre del usuario logueado (JWT).
     *
     * @param string $endpoint
     * @param array $data
     * @return \Illuminate\Http\Client\Response
     */
    public static function createAsUser(string $endpoint, array $data): Response
    {
        return self::sendAsUser('POST', fn (PendingRequest $client) => $client->post($endpoint, $data));
    }

    /**
     * Actualiza un recurso en nombre del usuario logueado (JWT).
     */
    /** Reemplazo completo de un recurso (PUT) en nombre del usuario (JWT). */
    public static function putAsUser(string $endpoint, array $data): Response
    {
        return self::sendAsUser('PUT', fn (PendingRequest $client) => $client->put($endpoint, $data));
    }

    public static function updateAsUser(string $endpoint, $id, array $data): Response
    {
        return self::sendAsUser('PATCH', fn (PendingRequest $client) => $client->patch("{$endpoint}/{$id}", $data));
    }

    /**
     * Elimina un recurso en nombre del usuario logueado (JWT).
     */
    public static function deleteAsUser(string $endpoint, $id): Response
    {
        return self::sendAsUser('DELETE', fn (PendingRequest $client) => $client->delete("{$endpoint}/{$id}"));
    }


    /**
     * Envía una petición POST con archivos (multipart/form-data).
     *
     * @param string $endpoint El endpoint de la API.
     * @param Request $request La petición original de Laravel que contiene los datos y el archivo.
     * @param string $fileKey El nombre del campo del archivo (ej: 'imagen').
     * @return \Illuminate\Http\Client\Response
     */
    public static function postWithFile(string $endpoint, Request $request, string $fileKey): Response
    {
        $client = self::clientWithApiKey(true)->asMultipart();

        // Adjuntamos el archivo si existe en la petición.
        if ($request->hasFile($fileKey)) {
            $client->attach(
                $fileKey,
                file_get_contents($request->file($fileKey)),
                $request->file($fileKey)->getClientOriginalName()
            );
        }

        // Adjuntamos el resto de los datos del formulario.
        foreach ($request->except($fileKey) as $key => $value) {
             if ($value !== null) {
                $client->attach($key, $value);
            }
        }

        // Para actualizar, Laravel envía un campo _method='PATCH' que debemos manejar.
        // if ($request->input('_method') === 'PATCH') {
        //     return $client->post("{$endpoint}");
        // }

if ($request->input('_method') === 'PATCH') {
            return $client->patch("{$endpoint}"); // Cambiado de post() a patch()
        }

        return $client->post($endpoint);
    }

    public static function getPublicAll(string $endpoint, array $query = []): Response
    {
        // Usamos el cliente base sin la API Key
        return self::client()->get($endpoint, $query);
    }
}
