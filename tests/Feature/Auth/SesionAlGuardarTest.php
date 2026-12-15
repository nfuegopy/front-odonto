<?php

namespace Tests\Feature\Auth;

use App\Http\Helpers\ApiSession;
use App\Http\Helpers\ClinicContext;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Session\TokenMismatchException;
use Tests\TestCase;

/**
 * Regresión (15/12/2026): al guardar una Persona o un Paciente la aplicación mostraba el
 * login aunque la sesión seguía abierta. Sin Referer, back() iba a `/`, y `/` mostraba el login.
 */
class SesionAlGuardarTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://api-seguro.test';

    /** @var list<array{method: string, path: string, clinic: ?string, query: array, body: array}> */
    private array $sent = [];

    /** @var array<string, array{0: int, 1: mixed}> respuestas por "MÉTODO /ruta" */
    private array $routes = [];

    /** clinic_admin según la matriz aprobada. */
    private array $permissions = [
        'clinic.patients.read', 'clinic.patients.create', 'clinic.patients.update', 'clinic.patients.manage',
        'clinic.professionals.read', 'clinic.professionals.write', 'clinic.appointments.read', 'clinic.appointments.write',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api_seguro.url' => self::API]);
        $this->withoutVite();
        Http::preventStrayRequests();
        Http::fake(function (Request $r) {
            $path = (string) parse_url($r->url(), PHP_URL_PATH);
            parse_str((string) parse_url($r->url(), PHP_URL_QUERY), $query);
            $this->sent[] = ['method' => $r->method(), 'path' => $path, 'clinic' => $r->header('X-Clinic-Id')[0] ?? null, 'query' => $query, 'body' => $r->data()];
            if ($path === '/clinic/context') {
                return Http::response(['clinic_id' => 11, 'clinic_name' => 'Clinica Mia', 'membership_id' => 1, 'roles' => ['clinic_admin'], 'permissions' => $this->permissions]);
            }
            [$status, $body] = $this->routes["{$r->method()} {$path}"] ?? [599, ['message' => 'no simulado']];

            return Http::response($body, $status);
        });

        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        $jwt = $b64(['alg' => 'HS256']).'.'.$b64(['sub' => 4, 'authz_version' => 1, 'exp' => time() + 900]).'.firma';
        $this->actingAs(User::factory()->create())->withSession([
            ApiSession::ACCESS => $jwt,
            ApiSession::REFRESH => 'rt',
            'user_from_api' => ['id' => 4, 'email' => 'd@example.test', 'nombre' => 'Dana', 'apellido' => 'D', 'rol' => null, 'platform_roles' => [],
                'memberships' => [['clinic_id' => 11, 'clinic_name' => 'Clinica Mia', 'roles' => [['code' => 'clinic_admin', 'name' => 'Admin']]]]],
            ClinicContext::KEY => ['clinic_id' => 11, 'clinic_name' => 'Clinica Mia', 'membership_id' => 1, 'roles' => ['clinic_admin'], 'permissions' => $this->permissions],
        ]);
    }

    /** Navegación de Inertia (XHR), sin Referer. */
    private function inertia(string $url)
    {
        return $this->get($url, [
            'X-Inertia' => 'true',
            'X-Requested-With' => 'XMLHttpRequest',
            'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
        ]);
    }

    private const LISTA = ['data' => [], 'total' => 0, 'page' => 1, 'limit' => 20, 'totalPages' => 0];

    private const ALTA = ['persona' => ['nombre' => 'Ana', 'apellido' => 'Prueba']];

    public function test_guardar_un_paciente_sin_referer_vuelve_a_la_lista_y_no_al_login(): void
    {
        $this->routes = ['GET /clinic/patients' => [200, self::LISTA], 'POST /clinic/patients' => [201, ['id' => 1, 'numero_ficha' => 7]]];
        $this->inertia('/clinica/pacientes')->assertOk();

        $this->post('/clinica/pacientes', self::ALTA)->assertRedirect(url('/clinica/pacientes'))->assertSessionHasNoErrors();
        $this->assertAuthenticated('web');
    }

    public function test_los_errores_de_validacion_vuelven_al_formulario_sin_referer(): void
    {
        $this->routes = ['GET /clinic/patients' => [200, self::LISTA]];
        $this->inertia('/clinica/pacientes')->assertOk();

        $this->post('/clinica/pacientes', ['persona' => ['nombre' => '']])
            ->assertRedirect(url('/clinica/pacientes'))->assertSessionHasErrors('persona.nombre');
        $this->assertAuthenticated('web');
    }

    public function test_un_403_informa_el_permiso_y_no_cierra_la_sesion(): void
    {
        $this->routes = ['GET /clinic/patients' => [200, self::LISTA], 'POST /clinic/patients' => [403, ['code' => 'CLINIC_PERMISSION_DENIED']]];
        $this->inertia('/clinica/pacientes')->assertOk();

        $this->post('/clinica/pacientes', self::ALTA)->assertRedirect(url('/clinica/pacientes'))
            ->assertSessionHasErrors(['general' => 'Tu rol en esta clínica no permite esta acción.']);
        $this->assertAuthenticated('web');
        $this->assertNotNull(session(ApiSession::ACCESS));
    }

    public function test_un_401_en_la_escritura_renueva_avisa_y_no_repite_el_alta(): void
    {
        $this->routes = ['GET /clinic/patients' => [200, self::LISTA], 'POST /clinic/patients' => [401, []],
            'POST /auth/refresh' => [200, ['access_token' => 'nuevo', 'refresh_token' => 'rt-2']]];
        $this->inertia('/clinica/pacientes')->assertOk();

        $this->post('/clinica/pacientes', self::ALTA)->assertRedirect(url('/clinica/pacientes'))
            ->assertSessionHasErrors(['general' => 'La sesión se renovó y la operación no se guardó. Volvé a intentarlo.']);
        $this->assertCount(1, array_filter($this->sent, fn ($c) => $c['method'] === 'POST' && $c['path'] === '/clinic/patients'));
        $this->assertSame('nuevo', session(ApiSession::ACCESS));
        $this->assertAuthenticated('web');
    }

    public function test_la_raiz_con_sesion_va_al_inicio_y_sin_sesion_muestra_el_login(): void
    {
        $this->get('/')->assertRedirect(route('dashboard'));
        auth('web')->logout();
        $this->get('/')->assertOk()->assertInertia(fn ($p) => $p->component('Auth/Login'));
    }

    public function test_el_limite_de_solicitudes_al_renovar_no_cierra_la_sesion(): void
    {
        $this->withSession([ApiSession::EXPIRES => time() + 5]);
        $this->routes = ['POST /auth/refresh' => [429, ['message' => 'Too Many Requests']], 'GET /clinic/patients' => [200, self::LISTA]];

        $this->get('/clinica/pacientes')->assertOk();
        $this->assertAuthenticated('web');
        $this->assertSame('rt', session(ApiSession::REFRESH));
    }

    public function test_419_conserva_el_formulario_con_sesion_y_pide_ingresar_sin_ella(): void
    {
        Route::post('/prueba-419', fn () => throw new TokenMismatchException)->middleware('web');
        $cabeceras = ['X-Inertia' => 'true', 'Referer' => url('/clinica/pacientes')];

        $this->post('/prueba-419', [], $cabeceras)->assertStatus(303)
            ->assertRedirect(url('/clinica/pacientes'))->assertSessionHasErrors(['general', 'api_error']);
        auth('web')->logout();
        $this->post('/prueba-419', [], $cabeceras)->assertStatus(303)
            ->assertRedirect(route('login'))->assertSessionHas('status', ApiSession::EXPIRED_MESSAGE);
    }
}
