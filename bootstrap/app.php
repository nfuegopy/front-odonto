<?php

use App\Http\Helpers\ApiSession;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            // Continuidad de sesión API (renovación del JWT y cierre controlado). Va ANTES de
            // HandleInertiaRequests porque este resuelve el menú (llamada a la API) en su fase previa.
            \App\Http\Middleware\EnsureApiSession::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\RecordarPaginaAnterior::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            // V1-8: filtro de interfaz para /plataforma/* (la API sigue siendo la autoridad).
            'platform.admin' => \App\Http\Middleware\EnsurePlatformAdmin::class,
            // V1-7: clínica elegida revalidada con la API (`clinic` o `clinic:optional`).
            'clinic' => \App\Http\Middleware\EnsureClinicContext::class,
            // Persona general: administrador de plataforma o `Administrador` heredado.
            'persona.admin' => \App\Http\Middleware\EnsurePersonaAdmin::class,
            // V1-7: pantallas heredadas solo para el rol global `Administrador`.
            'legacy.admin' => \App\Http\Middleware\EnsureLegacyAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Las mediciones de un formulario con errores no se copian a la sesión.
        $exceptions->dontFlash(['piezas']);
        // Formulario abierto más tiempo que la sesión: Laravel responde 419 antes de llegar al
        // controlador (no se guardó nada). Inertia lo mostraría como una ventana de error en inglés.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            if ($response->getStatusCode() !== 419 || ! $request->header('X-Inertia')) {
                return $response;
            }
            if (! $request->user()) {
                return redirect()->route('login', [], 303)->with('status', ApiSession::EXPIRED_MESSAGE);
            }
            $aviso = 'La página estuvo abierta mucho tiempo y no se guardó. Tus datos siguen acá: volvé a intentarlo.';

            return back(303)->withErrors(['general' => $aviso, 'api_error' => $aviso]);
        });
    })->create();
