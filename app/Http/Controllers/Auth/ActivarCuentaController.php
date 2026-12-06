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
 * V1-2a — Activación de una cuenta creada por un flujo administrativo.
 *
 * - El token llega en el FRAGMENTO de la URL (/activar-cuenta#token=…): el navegador
 *   no lo envía al servidor en el GET. La página lo captura en memoria, lo retira de la
 *   barra de direcciones y lo envía solo en el POST.
 * - El token nunca va en props de Inertia, en la sesión (sin withInput), ni en logs.
 * - No inicia sesión ni concede roles: la API solo verifica el correo y fija la contraseña.
 * - No depende del registro público (que sigue cerrado).
 */
class ActivarCuentaController extends Controller
{
    public const TOKEN_PATTERN = '/^[A-Za-z0-9_-]{16,128}$/';

    public const INVALID_LINK_MESSAGE = 'El enlace de activación es inválido, ya se usó o expiró. Pedí uno nuevo al administrador.';

    public function create(): Response
    {
        return Inertia::render('Auth/ActivarCuenta')
            ->toResponse(request())
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->only(['token', 'password', 'password_confirmation']), [
            'token' => ['required', 'string', 'regex:'.self::TOKEN_PATTERN],
            'password' => ['required', 'string', 'min:8', 'confirmed', function ($attribute, $value, $fail) {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('La contraseña no puede superar los 72 bytes.');
                }
            }],
        ], [
            'token.required' => self::INVALID_LINK_MESSAGE,
            'token.regex' => self::INVALID_LINK_MESSAGE,
        ], [
            'password' => 'contraseña',
        ]);

        // Sin withInput(): ni el token ni las contraseñas se guardan en la sesión.
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $input = $validator->validated();

        try {
            ApiHelper::activateAccount(
                (string) $input['token'],
                (string) $input['password'],
                (string) $request->input('password_confirmation'),
            );
        } catch (RequestException $e) {
            $status = $e->response?->status();
            if ($status === 400) {
                return back()->withErrors(['token' => self::INVALID_LINK_MESSAGE]);
            }
            if ($status === 429) {
                return back()->withErrors(['general' => 'Demasiados intentos. Esperá un minuto e intentá de nuevo.']);
            }
            Log::error('Activación: la API respondió con error.', ['status' => $status]);

            return back()->withErrors(['general' => 'El servicio no está disponible. Intentá nuevamente más tarde.']);
        } catch (ConnectionException $e) {
            Log::error('Activación: no se pudo conectar con la API.');

            return back()->withErrors(['general' => 'El servicio no está disponible. Intentá nuevamente más tarde.']);
        }

        return redirect()->route('login')
            ->with('status', 'Cuenta activada. Ya podés iniciar sesión con tu correo y tu nueva contraseña.');
    }
}
