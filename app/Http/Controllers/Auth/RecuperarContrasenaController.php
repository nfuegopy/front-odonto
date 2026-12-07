<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Recuperación de contraseña sobre el contrato existente de la API (OD-007):
 *   POST /auth/forgot-password {email}            → respuesta uniforme + código por correo
 *   POST /auth/reset-password  {token, nueva_password}
 *
 * - No crea otro mecanismo: reutiliza los endpoints y la plantilla de correo de la API.
 * - El código y las contraseñas nunca van a props, sesión (sin withInput), logs ni HTML.
 * - La respuesta a la solicitud es la misma exista o no la cuenta (sin enumeración).
 * - No inicia sesión automáticamente; al terminar redirige al login.
 */
class RecuperarContrasenaController extends Controller
{
    public const CODE_PATTERN = '/^[A-Za-z0-9_-]{16,128}$/';

    public const SENT_MESSAGE = 'Si el correo corresponde a una cuenta activa, te enviamos un código de recuperación. Revisá tu bandeja de entrada: el código vence en 1 hora.';

    public const INVALID_CODE_MESSAGE = 'El código es inválido, ya se usó o venció. Pedí uno nuevo.';

    public const UNAVAILABLE_MESSAGE = 'El servicio no está disponible. Intentá nuevamente más tarde.';

    public function create(): Response
    {
        return $this->noStore(Inertia::render('Auth/OlvideContrasena', [
            'status' => session('status'),
        ])->toResponse(request()));
    }

    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->only('email'), [
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [], ['email' => 'correo electrónico']);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->only('email'));
        }

        try {
            ApiHelper::forgotPassword(mb_strtolower(trim((string) $validator->validated()['email'])));
        } catch (RequestException $e) {
            $status = $e->response?->status();
            if ($status === 429) {
                return back()->withErrors(['email' => 'Demasiadas solicitudes. Esperá un minuto e intentá de nuevo.']);
            }
            // La API responde 200 uniforme; un 4xx distinto es un error de formato.
            if ($status !== null && $status < 500) {
                return back()->withErrors(['email' => 'Revisá el correo ingresado.'])->withInput($request->only('email'));
            }
            Log::error('Recuperación: la API respondió con error.', ['status' => $status]);

            return back()->withErrors(['general' => self::UNAVAILABLE_MESSAGE]);
        } catch (ConnectionException $e) {
            Log::error('Recuperación: no se pudo conectar con la API.');

            return back()->withErrors(['general' => self::UNAVAILABLE_MESSAGE]);
        }

        return redirect()->route('password.reset')->with('status', self::SENT_MESSAGE);
    }

    public function edit(): Response
    {
        return $this->noStore(Inertia::render('Auth/RestablecerContrasena', [
            'status' => session('status'),
        ])->toResponse(request()));
    }

    public function update(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->only(['code', 'password', 'password_confirmation']), [
            'code' => ['required', 'string', 'regex:'.self::CODE_PATTERN],
            'password' => ['required', 'string', 'min:8', 'confirmed', function ($attribute, $value, $fail) {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('La contraseña no puede superar los 72 bytes.');
                }
            }],
        ], [
            'code.required' => 'Ingresá el código que recibiste por correo.',
            'code.regex' => 'El código no tiene el formato esperado. Copialo completo desde el correo.',
            'password.confirmed' => 'La confirmación de la contraseña no coincide.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ], ['password' => 'contraseña']);

        // Sin withInput(): ni el código ni las contraseñas quedan en la sesión.
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $input = $validator->validated();

        try {
            ApiHelper::resetPassword((string) $input['code'], (string) $input['password']);
        } catch (RequestException $e) {
            $status = $e->response?->status();
            if ($status === 400) {
                return back()->withErrors(['code' => self::INVALID_CODE_MESSAGE]);
            }
            if ($status === 429) {
                return back()->withErrors(['general' => 'Demasiados intentos. Esperá un minuto e intentá de nuevo.']);
            }
            Log::error('Restablecimiento: la API respondió con error.', ['status' => $status]);

            return back()->withErrors(['general' => self::UNAVAILABLE_MESSAGE]);
        } catch (ConnectionException $e) {
            Log::error('Restablecimiento: no se pudo conectar con la API.');

            return back()->withErrors(['general' => self::UNAVAILABLE_MESSAGE]);
        }

        return redirect()->route('login')
            ->with('status', 'Contraseña actualizada. Ya podés iniciar sesión con tu contraseña nueva.');
    }

    private function noStore(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
