<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * V1-8 — Filtro de interfaz para /plataforma/*: exige que la sesión del servidor tenga
 * `platform_admin` entre los roles de plataforma obtenidos de la API al iniciar sesión.
 *
 * NO es la autoridad: la API revalida la asignación activa en cada petición
 * (PlatformAdminGuard) y responde 403 si fue revocada. Nunca lee datos del navegador.
 */
class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! self::isPlatformAdmin($request)) {
            abort(403, 'Se requiere el rol de administrador de plataforma.');
        }

        return $next($request);
    }

    public static function isPlatformAdmin(Request $request): bool
    {
        if (! $request->hasSession() || ! $request->user()) {
            return false;
        }

        $roles = $request->session()->get('user_from_api.platform_roles');

        return is_array($roles)
            && in_array(AuthenticatedSessionController::PLATFORM_ADMIN, $roles, true);
    }
}
