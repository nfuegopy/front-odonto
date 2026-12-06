<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use App\Http\Helpers\ApiSession;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AuthenticatedSessionController extends Controller
{
    private const ROL_PERMITIDO = 'Administrador';

    /** Rol de plataforma que habilita el panel de plataforma (V1-7a). */
    public const PLATFORM_ADMIN = 'platform_admin';

    /**
     * Muestra la vista de login.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Maneja la petición de autenticación.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        // 1. Llamada a la API (sin registrar correo, token ni respuesta).
        try {
            $response = ApiHelper::login((string) $request->email, (string) $request->password);
        } catch (RequestException $e) {
            $status = $e->response?->status();

            // Fallo del servidor de la API (5xx) o sin respuesta: no es un error de
            // credenciales, por lo que no se incrementan ni se borran los intentos previos.
            if ($status === null || $e->response->serverError()) {
                Log::error('Login: la API de autenticación respondió con error de servidor.', ['status' => $status]);

                throw ValidationException::withMessages([
                    'email' => 'El servicio de autenticación no está disponible. Intente nuevamente más tarde.',
                ]);
            }

            RateLimiter::hit($request->throttleKey());
            Log::warning('Login rechazado por la API.', ['status' => $e->response?->status()]);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        } catch (ConnectionException $e) {
            Log::error('Login: no se pudo conectar con la API de autenticación.');

            throw ValidationException::withMessages([
                'email' => 'El servicio de autenticación no está disponible. Intente nuevamente más tarde.',
            ]);
        }

        // 2. Validación estricta de la estructura antes de cualquier efecto secundario.
        $data = $this->validarRespuestaLogin($response->json());

        if ($data === null) {
            Log::error('Login: respuesta de la API incompleta o inválida.');

            throw ValidationException::withMessages([
                'email' => 'No se pudo completar el inicio de sesión. Intente nuevamente más tarde.',
            ]);
        }

        // 3. Restricción de acceso al panel (V1-7a): rol global heredado `Administrador`
        //    O rol de plataforma `platform_admin` ACTIVO según la API (/auth/me con el
        //    token recién emitido). Nunca se toma de datos del navegador.
        $esAdminHeredado = (($data['user']['rol']['nombre'] ?? null) === self::ROL_PERMITIDO);
        $rolesPlataforma = $this->obtenerRolesPlataforma($data['access_token']);
        $esAdminPlataforma = in_array(self::PLATFORM_ADMIN, $rolesPlataforma ?? [], true);

        if (! $esAdminHeredado && ! $esAdminPlataforma) {
            throw ValidationException::withMessages([
                'email' => $rolesPlataforma === null
                    ? 'No se pudo completar el inicio de sesión. Intente nuevamente más tarde.'
                    : 'Acceso denegado. Esta sección es solo para administradores.',
            ]);
        }

        $data['user']['platform_roles'] = $rolesPlataforma ?? [];

        // 4. Usuario local y sesión. Se captura el estado previo ANTES de cualquier
        //    escritura para poder restaurarlo si algo falla a mitad de camino.
        $guard = Auth::guard('web');
        $estadoPrevio = $this->capturarEstadoAuth($guard, $request);

        try {
            $user = User::firstOrCreate(
                ['email' => $data['user']['email']],
                [
                    'name' => $data['user']['nombre'] . ' ' . $data['user']['apellido'],
                    'password' => Hash::make(Str::random(40)), // No se usa: la autenticación es contra la API.
                ]
            );

            $guard->login($user, $request->boolean('remember'));

            // Tokens solo en la sesión del servidor (nunca en props, HTML ni logs).
            ApiSession::store($data['access_token'], $data['refresh_token']);
            Session::put('user_from_api', $data['user']);

            $request->session()->regenerate();
        } catch (Throwable $e) {
            Log::error('Login: error interno al establecer la sesión.', ['exception' => get_class($e)]);

            $this->restaurarEstadoAuth($guard, $request, $estadoPrevio);

            throw ValidationException::withMessages([
                'email' => 'No se pudo completar el inicio de sesión. Intente nuevamente más tarde.',
            ]);
        }

        RateLimiter::clear($request->throttleKey());
        Log::info('Login de administrador exitoso.');

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Roles de plataforma activos (GET /auth/me). Devuelve null si la API no respondió
     * o la respuesta es inválida (el llamador decide de forma restrictiva).
     * No registra el token ni la respuesta.
     *
     * @return list<string>|null
     */
    private function obtenerRolesPlataforma(string $accessToken): ?array
    {
        try {
            $roles = ApiHelper::meWithToken($accessToken)->json('platform_roles');
        } catch (Throwable $e) {
            Log::warning('Login: no se pudieron obtener los roles de plataforma.', ['exception' => get_class($e)]);

            return null;
        }

        if (! is_array($roles)) {
            return null;
        }

        return array_values(array_filter($roles, fn ($r) => is_string($r) && $r !== ''));
    }

    /**
     * Cierra la sesión del usuario.
     */
    public function destroy(Request $request): RedirectResponse
    {
        // Revoca el refresh token en la API (si existe); nunca bloquea el logout local.
        ApiSession::revokeRemote();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Session::forget([...ApiSession::keys(), 'user_from_api', 'menu_grupos']);
        return redirect('/');
    }

    /**
     * Claves de sesión que este login puede escribir y que deben poder restaurarse.
     *
     * @return list<string>
     */
    private function clavesSesionAuth(StatefulGuard $guard): array
    {
        $claves = [...ApiSession::keys(), 'user_from_api', 'password_hash_web'];

        if (method_exists($guard, 'getName')) {
            $claves[] = $guard->getName();
        }

        return $claves;
    }

    /**
     * Captura la identidad y las claves de sesión de autenticación previas al login.
     *
     * @return array{user: mixed, sesion: array<string, array{presente: bool, valor: mixed}>}
     */
    private function capturarEstadoAuth(StatefulGuard $guard, Request $request): array
    {
        $sesion = [];
        foreach ($this->clavesSesionAuth($guard) as $clave) {
            $sesion[$clave] = [
                'presente' => $request->session()->has($clave),
                'valor' => $request->session()->get($clave),
            ];
        }

        return [
            'user' => $guard->user(),
            'sesion' => $sesion,
        ];
    }

    /**
     * Restaura el estado previo: invitado sin autenticación ni tokens nuevos, o la
     * sesión previa con su identidad. Si la restauración falla, invalida la sesión
     * como medida de seguridad (prioriza no dejar una autenticación parcial).
     *
     * @param  array{user: mixed, sesion: array<string, array{presente: bool, valor: mixed}>}  $estado
     */
    private function restaurarEstadoAuth(StatefulGuard $guard, Request $request, array $estado): void
    {
        try {
            if (method_exists($guard, 'getRecallerName')) {
                Cookie::unqueue($guard->getRecallerName());
            }

            foreach ($estado['sesion'] as $clave => $info) {
                if ($info['presente']) {
                    $request->session()->put($clave, $info['valor']);
                } else {
                    $request->session()->forget($clave);
                }
            }

            if ($estado['user'] instanceof Authenticatable) {
                $guard->setUser($estado['user']);
            } elseif (method_exists($guard, 'forgetUser')) {
                $guard->forgetUser();
            }
        } catch (Throwable $e) {
            Log::critical('Login: falló la restauración del estado de sesión; se invalida la sesión por seguridad.', [
                'exception' => get_class($e),
            ]);

            try {
                $request->session()->invalidate();
                if (method_exists($guard, 'forgetUser')) {
                    $guard->forgetUser();
                }
            } catch (Throwable $e2) {
                Log::critical('Login: no se pudo invalidar la sesión tras un fallo; el estado de sesión puede ser inconsistente.', [
                    'exception' => get_class($e2),
                ]);
            }
        }
    }

    /**
     * Valida la respuesta de /auth/login. Devuelve los datos normalizados o null si es inválida.
     *
     * @param  mixed  $data
     * refresh_token es opcional por compatibilidad; si viene, debe ser un string no vacío.
     *
     * @return array{access_token: string, refresh_token: string|null, user: array<string, mixed>}|null
     */
    private function validarRespuestaLogin($data): ?array
    {
        if (! is_array($data)) {
            return null;
        }

        $token = $data['access_token'] ?? null;
        $user = $data['user'] ?? null;

        if (! is_string($token) || trim($token) === '' || ! is_array($user)) {
            return null;
        }

        $refreshToken = $data['refresh_token'] ?? null;
        if (array_key_exists('refresh_token', $data)
            && (! is_string($refreshToken) || trim($refreshToken) === '')) {
            return null;
        }

        $id = $user['id'] ?? null;
        $idValido = (is_int($id) && $id > 0)
            || (is_string($id) && trim($id) !== '');

        $email = $user['email'] ?? null;
        $emailValido = is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;

        $nombre = $user['nombre'] ?? null;
        $apellido = $user['apellido'] ?? null;
        // Deben estar presentes y ser strings; se admite cadena vacía.
        $textosValidos = is_string($nombre) && is_string($apellido);

        // El rol global heredado es opcional (un platform_admin puede no tenerlo);
        // si viene, debe ser un objeto con nombre no vacío.
        $rol = $user['rol'] ?? null;
        $rolNombre = is_array($rol) ? ($rol['nombre'] ?? null) : null;
        $rolValido = $rol === null || (is_string($rolNombre) && trim($rolNombre) !== '');

        if (! $idValido || ! $emailValido || ! $textosValidos || ! $rolValido) {
            return null;
        }

        return [
            'access_token' => $token,
            'refresh_token' => $refreshToken,
            'user' => $user,
        ];
    }
}
