<?php

namespace App\Http\Middleware;

use App\Http\Helpers\ApiHelper;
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
        ];
    }

    private function resolveMenu(Request $request): array
    {
        if (!$request->user() || !$request->session()->has('api_token')) {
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
            '/negocio/comprobantes'           => '/negocio/comprobantes',
            '/negocio/comprobantes-ventas'    => '/negocio/comprobantes-ventas',
            '/negocio/contribuyentes'         => '/negocio/contribuyentes',
            '/negocio/exportaciones'          => '/negocio/exportaciones',
            '/negocio/asignaciones-contables' => '/negocio/asignaciones-contables',
            '/ocr-tax'                        => '/ocr/cargar',
            '/cobranzas/suscripciones'        => '/cobranzas/suscripciones',
            '/cobranzas/cuotas-pagos'         => '/cobranzas/cuotas-pagos',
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
