<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guarda la última página visitada con Inertia como "página anterior" de la sesión.
 *
 * Laravel solo la guarda en cargas completas; Inertia navega por XHR. Si el navegador no
 * envía Referer, back() usaba una página vieja (p. ej. el login) o `/`, y después de guardar
 * parecía que la sesión se había cerrado. Con Referer, back() lo sigue prefiriendo.
 */
class RecordarPaginaAnterior
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET')
            && $request->hasSession()
            && $response->getStatusCode() === 200
            && $response->headers->has('X-Inertia')) {
            $request->session()->setPreviousUrl($request->fullUrl());
        }

        return $response;
    }
}
