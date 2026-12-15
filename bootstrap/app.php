<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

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
        //
    })->create();
