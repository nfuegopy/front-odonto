<?php

namespace Tests\Feature;

use App\Http\Helpers\ApiSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Navegación base: "Inicio" (menú lateral, logo y botones "Volver al inicio") apunta a
 * la ruta `dashboard`, disponible para todo usuario autenticado; la sección Plataforma
 * depende del rol de plataforma obtenido de la API.
 */
class NavegacionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api_seguro.url' => 'http://api-seguro.test']);
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    private function loginAs(array $platformRoles, ?array $rol): void
    {
        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        $access = $b64(['alg' => 'HS256']).'.'.$b64(['sub' => 1, 'authz_version' => 1, 'exp' => time() + 900]).'.firma';
        $this->actingAs(User::factory()->create())->withSession([
            ApiSession::ACCESS => $access,
            ApiSession::REFRESH => 'rt-1',
            ApiSession::EXPIRES => ApiSession::expirationOf($access),
            'user_from_api' => ['id' => 1, 'email' => 'x@example.test', 'nombre' => 'Ana', 'apellido' => 'P', 'rol' => $rol, 'platform_roles' => $platformRoles],
            'menu_grupos' => [],
        ]);
    }

    public function test_la_ruta_de_inicio_es_unica_y_estable(): void
    {
        $this->assertSame('/dashboard', route('dashboard', absolute: false));
    }

    public function test_el_admin_de_plataforma_sin_rol_heredado_accede_al_inicio(): void
    {
        Http::fake();
        $this->loginAs(['platform_admin'], null);

        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Dashboard')->where('platform.isAdmin', true));
        // Sin rol heredado no se consulta el menú legacy.
        Http::assertNothingSent();
    }

    public function test_un_usuario_sin_rol_de_plataforma_ve_inicio_pero_no_plataforma(): void
    {
        Http::fake();
        $this->loginAs([], ['id' => 1, 'nombre' => 'Administrador']);

        $this->get('/dashboard')->assertOk()->assertInertia(fn (Assert $p) => $p->where('platform.isAdmin', false));
        $this->get('/plataforma/clinicas')->assertForbidden();
    }

    public function test_un_invitado_es_enviado_al_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/plataforma/clinicas')->assertRedirect(route('login'));
    }

    public function test_los_componentes_de_navegacion_usan_la_ruta_dashboard(): void
    {
        // Contrato estático: el logo, "Inicio" y "Volver al inicio" apuntan a route('dashboard').
        $sidebar = file_get_contents(resource_path('js/Layouts/Partials/SideBar.vue'));
        $home = file_get_contents(resource_path('js/Components/App/AppHomeButton.vue'));
        $this->assertGreaterThanOrEqual(2, substr_count($sidebar, "route('dashboard')"));
        $this->assertStringContainsString('aria-label="Ir al inicio"', $sidebar);
        $this->assertStringContainsString("route('dashboard')", $home);
        foreach (['Index', 'Show'] as $page) {
            $this->assertStringContainsString('<AppHomeButton', file_get_contents(resource_path("js/Pages/Plataforma/Clinicas/{$page}.vue")));
        }
    }
}
