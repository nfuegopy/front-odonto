<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Persona general: administrador de plataforma o, donde exista, el `Administrador` heredado.
 * Filtro de interfaz; la API decide en cada petición (PersonasAccessGuard).
 */
class EnsurePersonaAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! EnsurePlatformAdmin::isPlatformAdmin($request) && ! EnsureLegacyAdmin::isLegacyAdmin($request)) {
            abort(403, 'Esta sección es solo para el administrador del sistema.');
        }

        return $next($request);
    }
}
