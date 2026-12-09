<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * V1-7 — Las pantallas heredadas (admin/*, parametros/*, menú por rol) siguen siendo
 * solo para el rol global `Administrador`. Antes las protegía el propio login; desde
 * V1-7 entran también usuarios clínicos, así que el filtro pasa a las rutas.
 * El rol sale de la respuesta de la API guardada en la sesión del servidor.
 */
class EnsureLegacyAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! self::isLegacyAdmin($request)) {
            abort(403, 'Esta sección es solo para el administrador del sistema.');
        }

        return $next($request);
    }

    public static function isLegacyAdmin(Request $request): bool
    {
        return $request->hasSession()
            && $request->user() !== null
            && $request->session()->get('user_from_api.rol.nombre') === AuthenticatedSessionController::ROL_PERMITIDO;
    }
}
