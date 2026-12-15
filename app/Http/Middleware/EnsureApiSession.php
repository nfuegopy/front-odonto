<?php

namespace App\Http\Middleware;

use App\Http\Helpers\ApiSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mantiene viva la sesión API del panel:
 * - Antes del controlador: si el JWT vence en <= 60 s, lo renueva. Si la API rechaza la
 *   renovación, cierra la sesión Laravel sin ejecutar el controlador.
 * - Después del controlador: si alguna llamada marcó la sesión API como irrecuperable
 *   (401 sin renovación posible), descarta la respuesta, cierra la sesión Laravel y
 *   redirige al login. Funciona aunque los controladores capturen las excepciones.
 */
class EnsureApiSession
{
    public function handle(Request $request, Closure $next): Response
    {
        // Usuario Laravel autenticado SIN sesión de API (p. ej. la sesión del servidor
        // venció y la cookie "Recordarme" restauró solo el usuario local): el panel no
        // puede operar ni conocer sus roles. Se cierra y se pide iniciar sesión.
        if ($this->isOrphanWebSession($request)) {
            return $this->expired($request);
        }

        if ($this->hasApiSession($request) && ApiSession::expiresSoon()) {
            if (ApiSession::refresh() === ApiSession::REJECTED) {
                ApiSession::markInvalid();

                return $this->expired($request);
            }
        }

        $response = $next($request);

        if (ApiSession::isMarkedInvalid($request) && Auth::guard('web')->check()) {
            return $this->expired($request);
        }

        return $response;
    }

    private function isOrphanWebSession(Request $request): bool
    {
        return $request->hasSession()
            && Auth::guard('web')->check()
            && ApiSession::accessToken() === null;
    }

    private function hasApiSession(Request $request): bool
    {
        return $request->hasSession()
            && Auth::guard('web')->check()
            && ApiSession::accessToken() !== null;
    }

    private function expired(Request $request): Response
    {
        Log::info('Sesión cerrada: se pidió iniciar sesión de nuevo.', ['ruta' => $request->route()?->getName(), 'metodo' => $request->method()]);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['message' => ApiSession::EXPIRED_MESSAGE], 401);
        }

        // 303 en solicitudes no GET: este middleware corre fuera de HandleInertiaRequests, así que
        // no hereda su conversión 302->303; evita que un PATCH/DELETE se reenvíe a /login.
        return redirect()->route('login', [], $request->isMethod('GET') ? 302 : 303)
            ->with('status', ApiSession::EXPIRED_MESSAGE);
    }
}
