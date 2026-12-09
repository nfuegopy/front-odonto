<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use App\Http\Helpers\ApiSession;
use App\Http\Helpers\ClinicContext;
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
    /** Rol global heredado que habilita las pantallas heredadas (admin/*, parametros/*). */
    public const ROL_PERMITIDO = 'Administrador';

    public const SIN_ACCESO = 'Tu cuenta no tiene acceso activo a ninguna clínica. Pedí una invitación al administrador de tu clínica.';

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

        // 3. Acceso (V1-7): cuenta activa y verificada (la API ya lo exigió) con al menos
        //    una de: rol heredado `Administrador`, `platform_admin` ACTIVO o una membresía
        //    clínica ACTIVA. Roles y membresías salen SOLO de GET /auth/me con el token
        //    recién emitido; nunca de datos del navegador.
        $esAdminHeredado = (($data['user']['rol']['nombre'] ?? null) === self::ROL_PERMITIDO);
        $perfil = $this->obtenerPerfilAcceso($data['access_token']);
        $esAdminPlataforma = in_array(self::PLATFORM_ADMIN, $perfil['platform_roles'] ?? [], true);
        $membresias = $perfil['memberships'] ?? [];

        if (! $esAdminHeredado && ! $esAdminPlataforma && $membresias === []) {
            throw ValidationException::withMessages([
                'email' => $perfil === null
                    ? 'No se pudo completar el inicio de sesión. Intente nuevamente más tarde.'
                    : self::SIN_ACCESO,
            ]);
        }

        $data['user']['platform_roles'] = $perfil['platform_roles'] ?? [];
        $data['user']['memberships'] = $membresias;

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
            // Nunca heredar la clínica elegida por una sesión anterior (otro usuario).
            ClinicContext::forget();
            Session::forget('menu_grupos');

            $request->session()->regenerate();
        } catch (Throwable $e) {
            Log::error('Login: error interno al establecer la sesión.', ['exception' => get_class($e)]);

            $this->restaurarEstadoAuth($guard, $request, $estadoPrevio);

            throw ValidationException::withMessages([
                'email' => 'No se pudo completar el inicio de sesión. Intente nuevamente más tarde.',
            ]);
        }

        RateLimiter::clear($request->throttleKey());
        Log::info('Login exitoso.');

        // 5. Clínica: con una sola membresía se selecciona sola, pero validada por la API
        //    (GET /clinic/context). Con varias, el usuario elige en el selector.
        if (count($membresias) === 1) {
            try {
                ClinicContext::select($membresias[0]['clinic_id']);
            } catch (Throwable $e) {
                Log::warning('Login: no se pudo validar la clínica.', ['exception' => get_class($e)]);
            }
        }

        // Sin clínica elegida va al selector quien la necesita: varias membresías, o una
        // sola que no se pudo validar y no tiene otro panel (plataforma o heredado).
        $soloClinico = ! $esAdminHeredado && ! $esAdminPlataforma;
        if (ClinicContext::current() === null
            && (count($membresias) > 1 || ($membresias !== [] && $soloClinico))) {
            return redirect()->route('clinica.seleccionar');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Roles de plataforma y membresías clínicas activas (GET /auth/me). Devuelve null si
     * la API no respondió o la respuesta es inválida (el llamador decide de forma
     * restrictiva). Una API previa a V1-6 (sin `memberships`) equivale a "sin membresías".
     * No registra el token ni la respuesta.
     *
     * @return array{platform_roles: list<string>, memberships: list<array<string, mixed>>}|null
     */
    private function obtenerPerfilAcceso(string $accessToken): ?array
    {
        try {
            $me = ApiHelper::meWithToken($accessToken)->json();
        } catch (Throwable $e) {
            Log::warning('Login: no se pudo obtener el perfil de acceso.', ['exception' => get_class($e)]);

            return null;
        }

        $roles = is_array($me) ? ($me['platform_roles'] ?? null) : null;
        if (! is_array($roles)) {
            return null;
        }

        $memberships = array_key_exists('memberships', $me)
            ? ClinicContext::normalizeMemberships($me['memberships'])
            : [];
        if ($memberships === null) {
            return null;
        }

        return [
            'platform_roles' => array_values(array_filter($roles, fn ($r) => is_string($r) && $r !== '')),
            'memberships' => $memberships,
        ];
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
        Session::forget([...ApiSession::keys(), 'user_from_api', 'menu_grupos', ClinicContext::KEY]);
        return redirect('/');
    }

    /**
     * Claves de sesión que este login puede escribir y que deben poder restaurarse.
     *
     * @return list<string>
     */
    private function clavesSesionAuth(StatefulGuard $guard): array
    {
        $claves = [...ApiSession::keys(), 'user_from_api', 'password_hash_web', ClinicContext::KEY, 'menu_grupos'];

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
