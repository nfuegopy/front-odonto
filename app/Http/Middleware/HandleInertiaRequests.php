<?php

namespace App\Http\Middleware;

use App\Http\Helpers\ApiHelper;
use App\Http\Helpers\ClinicContext;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user'       => $request->user(),
                'userFromApi'=> $request->session()->get('user_from_api'),
            ],
            // Menú cargado server-side y cacheado en sesión.
            // Primera carga post-login: hace 1 llamada API y la guarda.
            // Cargas siguientes: lee de sesión sin ninguna llamada extra.
            'menuGrupos' => $this->resolveMenu($request),
            // V1-8: navegación de plataforma según el rol obtenido de la API al iniciar sesión.
            'platform' => [
                'isAdmin' => EnsurePlatformAdmin::isPlatformAdmin($request),
            ],
            // V1-7: clínica elegida y membresías (sin tokens). Solo navegación: la API
            // revalida clínica, membresía y permisos en cada petición.
            // Perezoso: se evalúa al renderizar, DESPUÉS de EnsureClinicContext (que corre
            // como middleware de ruta, tras este share).
            'clinic' => fn () => $this->clinicProps($request),
            // Fecha de hoy en Paraguay (PHP): referencia para validar fechas en el navegador.
            'hoy' => fn () => \App\Support\FechaParaguay::hoy(),
            'legacy' => [
                'isAdmin' => EnsureLegacyAdmin::isLegacyAdmin($request),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'clinicNotice' => fn () => $request->session()->get('clinic_notice'),
            ],
        ];
    }

    private function clinicProps(Request $request): array
    {
        if (! $request->user() || ! $request->hasSession()) {
            return ['current' => null, 'memberships' => []];
        }
        $ctx = ClinicContext::current();

        return [
            'current' => $ctx === null ? null : [
                'id' => $ctx['clinic_id'],
                'name' => $ctx['clinic_name'],
                'roles' => $ctx['roles'],
                'permissions' => $ctx['permissions'],
                ...(isset($ctx['navigation']) ? ['navigation' => $ctx['navigation'], 'dentistry' => $ctx['dentistry'] ?? false] : []),
            ],
            'memberships' => array_map(fn ($m) => [
                'id' => $m['clinic_id'],
                'name' => $m['clinic_name'],
                'roles' => $m['roles'],
            ], ClinicContext::memberships()),
        ];
    }

    private function resolveMenu(Request $request): array
    {
        // Menú heredado (por rol global): solo para el `Administrador` heredado.
        if (!$request->user() || !$request->session()->has('api_token') || !EnsureLegacyAdmin::isLegacyAdmin($request)) {
            return [];
        }

        // Si ya está en sesión, devolver directo sin llamada API
        if ($request->session()->has('menu_grupos')) {
            return $request->session()->get('menu_grupos', []);
        }

        try {
            $usuarioApi = $request->session()->get('user_from_api');
            $rolId = $usuarioApi['rol']['id'] ?? null;
            if (!$rolId) return [];

            $data = ApiHelper::getAsUser("roles/{$rolId}/menus")->json();
            $menu = $this->mapearUrls(is_array($data) ? $data : []);
            $request->session()->put('menu_grupos', $menu);
            return $menu;
        } catch (\Exception $e) {
            return [];
        }
    }

    private function mapearUrls(array $grupos): array
    {
        $urlMap = [
            '/usuarios'                       => '/admin/usuario',
            '/personas'                       => '/admin/persona',
            '/persona-documentos'             => '/admin/personadocumento',
            '/roles'                          => '/admin/roles',
            '/menu'                           => '/admin/menu',
            '/grupo-menu'                     => '/admin/menu-grupo',
            '/menu-rol'                       => '/admin/menuroles',
            '/tipos-documento'                => '/parametros/tipodocumento',
            '/pais'                           => '/parametros/pais',
            '/departamento'                   => '/parametros/departamento',
            '/ciudad'                         => '/parametros/ciudad',
        ];

        foreach ($grupos as &$grupo) {
            if (!empty($grupo['opciones']) && is_array($grupo['opciones'])) {
                foreach ($grupo['opciones'] as &$opcion) {
                    if (!empty($opcion['url']) && isset($urlMap[$opcion['url']])) {
                        $opcion['url'] = $urlMap[$opcion['url']];
                    }
                }
            }
        }
        return $grupos;
    }
}
