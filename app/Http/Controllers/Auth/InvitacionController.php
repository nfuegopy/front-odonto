<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use App\Http\Helpers\ApiSession;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * OD-006 INV-2 — Aceptación de invitaciones.
 *
 * - El token viaja en el fragmento (/invitacion#token=…); la página lo captura en
 *   memoria y lo envía solo en el cuerpo de los POST. Nunca en props, sesión, logs ni URL.
 * - Cuenta nueva: verifica el correo y fija su contraseña al aceptar.
 * - Cuenta existente: debe tener sesión iniciada en el panel con la MISMA cuenta; la API
 *   lo comprueba con el JWT de la sesión.
 * - La clínica y los roles los decide la API según la invitación.
 */
class InvitacionController extends Controller
{
    public const TOKEN_PATTERN = '/^[A-Za-z0-9_-]{16,128}$/';

    public const INVALID_MESSAGE = 'La invitación es inválida, ya se usó, fue revocada o venció. Pedí una nueva a quien te invitó.';

    public function create(Request $request): Response
    {
        return Inertia::render('Auth/AceptarInvitacion', [
            'hasSession' => Auth::guard('web')->check(),
        ])->toResponse($request)
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store, private');
    }

    public function preview(Request $request): JsonResponse
    {
        $token = (string) $request->input('token');
        if (! preg_match(self::TOKEN_PATTERN, $token)) {
            return response()->json(['message' => self::INVALID_MESSAGE], 400);
        }
        try {
            $data = ApiHelper::previewInvitation($token)->json();
        } catch (RequestException $e) {
            $status = $e->response?->status();
            if ($status === 400) {
                return response()->json(['message' => self::INVALID_MESSAGE], 400);
            }
            Log::error('Invitación: la API respondió con error en la vista previa.', ['status' => $status]);

            return response()->json(['message' => 'El servicio no está disponible.'], 503);
        } catch (ConnectionException $e) {
            return response()->json(['message' => 'El servicio no está disponible.'], 503);
        }

        $roles = is_array($data['roles'] ?? null) ? $data['roles'] : [];

        return response()->json([
            'clinic_name' => (string) ($data['clinic_name'] ?? ''),
            'roles' => array_values(array_map(fn ($r) => (string) ($r['name'] ?? ''), $roles)),
            'email_hint' => (string) ($data['email_hint'] ?? ''),
            'expires_at' => is_string($data['expires_at'] ?? null) ? $data['expires_at'] : null,
            'needs_password' => ($data['needs_password'] ?? true) === true,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function accept(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->only(['token', 'password', 'password_confirmation']), [
            'token' => ['required', 'string', 'regex:'.self::TOKEN_PATTERN],
            'password' => ['nullable', 'string', 'min:8', 'confirmed', function ($attribute, $value, $fail) {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('La contraseña no puede superar los 72 bytes.');
                }
            }],
        ], ['token.required' => self::INVALID_MESSAGE, 'token.regex' => self::INVALID_MESSAGE, 'password.confirmed' => 'La confirmación de la contraseña no coincide.'], ['password' => 'contraseña']);

        // Sin withInput(): ni el token ni las contraseñas quedan en la sesión.
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }
        $input = $validator->validated();
        $access = Auth::guard('web')->check() ? ApiSession::accessToken() : null;

        try {
            $result = ApiHelper::acceptInvitation(
                (string) $input['token'],
                $input['password'] ?? null,
                (string) $request->input('password_confirmation'),
                $access,
            )->json();
        } catch (RequestException $e) {
            $status = $e->response?->status();
            $message = $e->response?->json('message');
            $message = is_string($message) ? $message : null;

            return back()->withErrors(match (true) {
                $status === 400 => ['token' => self::INVALID_MESSAGE],
                $status === 401 => ['general' => 'Esta invitación es para una cuenta existente: iniciá sesión con esa cuenta y volvé a abrir el enlace del correo.'],
                $status === 403 => ['general' => 'La invitación corresponde a otra cuenta. Cerrá sesión e ingresá con la cuenta invitada.'],
                $status === 409 => ['general' => $message ?? 'No se pudo aceptar la invitación.'],
                $status === 422 => ['password' => $message ?? 'Revisá la contraseña.'],
                $status === 429 => ['general' => 'Demasiados intentos. Esperá un minuto.'],
                default => ['general' => 'El servicio no está disponible. Intentá nuevamente más tarde.'],
            });
        } catch (ConnectionException $e) {
            return back()->withErrors(['general' => 'El servicio no está disponible. Intentá nuevamente más tarde.']);
        }

        $clinic = is_array($result) ? (string) ($result['clinic_name'] ?? '') : '';
        if (is_array($result) && ($result['account_activated'] ?? false) === true) {
            return redirect()->route('login')->with('status', "Cuenta activada y te sumaste a {$clinic}. Ya podés iniciar sesión.");
        }

        return redirect()->route('dashboard')->with('success', "Te sumaste a {$clinic}.");
    }
}
