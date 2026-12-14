<?php

namespace Tests\Feature\Clinica;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Helpers\ApiSession;
use App\Http\Helpers\ClinicContext;
use App\Http\Middleware\EnsureClinicContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * V1-7 — Login único para usuarios clínicos y contexto de clínica (B3).
 * La API simulada aplica las reglas de V1-6: /clinic/context responde 200 solo para
 * las clínicas en $this->allowed, 403 para el resto.
 */
class ContextoClinicoTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://api-seguro.test';

    /** @var list<array{path: string, bearer: ?string, clinic: ?string}> */
    private array $sent = [];

    private string $access;

    /** @var array<int, string> clínicas con acceso efectivo en la API (id => nombre) */
    private array $allowed = [];

    /** @var list<array<string, mixed>> */
    private array $memberships = [];

    private ?array $rol = null;

    private array $platformRoles = [];

    private mixed $meMemberships = null;

    /** Simula la API caída (503) para todo lo que no sea login. */
    private bool $down = false;

    /** Estado forzado para /clinic/members (p. ej. 403 por permiso). */
    private ?int $membersStatus = null;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api_seguro.url' => self::API]);
        $this->withoutVite();
        Http::preventStrayRequests();
        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        $this->access = $b64(['alg' => 'HS256']).'.'.$b64(['sub' => 4, 'authz_version' => 3, 'exp' => time() + 900]).'.firma';
        $this->fakeApi();
    }

    private function membership(int $id, string $name, string $role = 'dentist'): array
    {
        return [
            'membership_id' => 100 + $id,
            'clinic' => ['id' => $id, 'name' => $name, 'code' => null],
            'roles' => [['code' => $role, 'name' => $role]],
            'permissions' => $role === 'clinic_admin' ? ['clinic.members.read'] : [],
        ];
    }

    private function fakeApi(): void
    {
        Http::fake(function (Request $request) {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);
            $auth = $request->header('Authorization')[0] ?? null;
            $clinic = $request->header('X-Clinic-Id')[0] ?? null;
            $this->sent[] = ['path' => $path, 'bearer' => $auth ? Str::after($auth, 'Bearer ') : null, 'clinic' => $clinic];

            if ($this->down && $path !== '/auth/login') {
                return Http::response(['message' => 'caída'], 503);
            }
            if ($path === '/clinic/members' && $this->membersStatus !== null) {
                return Http::response(['code' => 'CLINIC_PERMISSION_DENIED'], $this->membersStatus);
            }

            return match ($path) {
                '/auth/login' => Http::response([
                    'access_token' => $this->access,
                    'refresh_token' => 'rt-login',
                    'user' => ['id' => 4, 'email' => 'dentista@example.test', 'nombre' => 'Dana', 'apellido' => 'Dentista', 'rol' => $this->rol],
                ]),
                '/auth/me' => Http::response([
                    'id' => 4,
                    'platform_roles' => $this->platformRoles,
                    'memberships' => $this->meMemberships ?? $this->memberships,
                ]),
                '/auth/memberships' => Http::response($this->memberships),
                '/clinic/context' => $this->contextResponse($clinic),
                '/clinic/members' => isset($this->allowed[(int) $clinic])
                    ? Http::response([['membership_id' => 1, 'user' => ['id' => 4, 'email' => 'dentista@example.test', 'nombre' => 'Dana', 'apellido' => 'Dentista'], 'status' => 'active', 'roles' => [['code' => 'clinic_admin', 'name' => 'Admin', 'status' => 'active']]]])
                    : Http::response(['code' => 'CLINIC_ACCESS_DENIED'], 403),
                '/auth/logout' => Http::response(['message' => 'ok']),
                default => Http::response(['message' => 'no simulado'], 599),
            };
        });
    }

    private function contextResponse(?string $clinic)
    {
        $id = (int) $clinic;
        if (! isset($this->allowed[$id])) {
            return Http::response(['code' => 'CLINIC_ACCESS_DENIED'], 403);
        }
        $m = collect($this->memberships)->firstWhere('clinic.id', $id);

        return Http::response([
            'clinic_id' => $id,
            'clinic_name' => $this->allowed[$id],
            'membership_id' => 100 + $id,
            'roles' => array_column($m['roles'] ?? [['code' => 'dentist']], 'code'),
            'permissions' => $m['permissions'] ?? [],
        ]);
    }

    private function login()
    {
        return $this->post('/login', ['email' => 'dentista@example.test', 'password' => 'clave-correcta-1']);
    }

    private function sentTo(string $path): array
    {
        return array_values(array_filter($this->sent, fn ($c) => $c['path'] === $path));
    }

    // --- Login ------------------------------------------------------------------

    public function test_odontologo_con_una_clinica_ingresa_y_la_clinica_se_elige_validada_por_la_api(): void
    {
        $this->memberships = [$this->membership(11, 'Clinica Mia')];
        $this->allowed = [11 => 'Clinica Mia'];

        $this->login()->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated('web');
        $this->assertSame(11, session(ClinicContext::KEY.'.clinic_id'));
        $this->assertSame(['dentist'], session(ClinicContext::KEY.'.roles'));
        $ctx = $this->sentTo('/clinic/context');
        $this->assertCount(1, $ctx);
        $this->assertSame('11', $ctx[0]['clinic']);
        $this->assertSame($this->access, $ctx[0]['bearer']);
    }

    public function test_si_la_api_no_confirma_la_unica_clinica_va_al_selector_sin_contexto(): void
    {
        $this->memberships = [$this->membership(11, 'Clinica Mia')];
        $this->allowed = []; // revocada entre /auth/me y /clinic/context

        $this->login()->assertRedirect(route('clinica.seleccionar', absolute: false));
        $this->assertAuthenticated('web');
        $this->assertNull(session(ClinicContext::KEY));
    }

    public function test_con_varias_clinicas_va_al_selector_y_elige_una(): void
    {
        $this->memberships = [$this->membership(11, 'Clinica Mia'), $this->membership(12, 'Clinica Sur', 'clinic_admin')];
        $this->allowed = [11 => 'Clinica Mia', 12 => 'Clinica Sur'];

        $this->login()->assertRedirect(route('clinica.seleccionar', absolute: false));
        $this->assertNull(session(ClinicContext::KEY));
        $this->assertCount(0, $this->sentTo('/clinic/context'));

        $this->get('/clinica/seleccionar')->assertOk()
            ->assertSee('Clinica Mia', false)->assertSee('Clinica Sur', false);

        $this->post('/clinica/seleccionar', ['clinic_id' => 12])->assertRedirect(route('dashboard', absolute: false));
        $this->assertSame(12, session(ClinicContext::KEY.'.clinic_id'));
        $this->assertSame(['clinic.members.read'], session(ClinicContext::KEY.'.permissions'));

        // Las llamadas siguientes llevan X-Clinic-Id de la clínica elegida.
        $this->get('/clinica/miembros')->assertOk();
        $members = $this->sentTo('/clinic/members');
        $this->assertSame('12', end($members)['clinic']);
    }

    public function test_elegir_una_clinica_sin_acceso_no_guarda_nada(): void
    {
        $this->memberships = [$this->membership(11, 'Clinica Mia'), $this->membership(12, 'Clinica Sur')];
        $this->allowed = [11 => 'Clinica Mia'];
        $this->login();

        $this->from('/clinica/seleccionar')->post('/clinica/seleccionar', ['clinic_id' => 99])
            ->assertSessionHasErrors(['clinic_id' => 'No tenés acceso activo a esa clínica.']);
        $this->assertNull(session(ClinicContext::KEY));

        $this->from('/clinica/seleccionar')->post('/clinica/seleccionar', ['clinic_id' => 'abc'])
            ->assertSessionHasErrors('clinic_id');
    }

    public function test_sin_membresias_ni_roles_de_administracion_no_ingresa(): void
    {
        $this->from('/login')->login()
            ->assertSessionHasErrors(['email' => AuthenticatedSessionController::SIN_ACCESO]);
        $this->assertGuest('web');
        $this->assertFalse(session()->has(ApiSession::ACCESS));
    }

    public function test_membresias_malformadas_en_me_no_conceden_acceso(): void
    {
        $this->meMemberships = [['clinic' => ['id' => '11'], 'roles' => []]];

        $this->from('/login')->login()->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_un_login_nuevo_no_hereda_la_clinica_de_la_sesion_anterior(): void
    {
        $this->memberships = [$this->membership(11, 'Clinica Mia'), $this->membership(12, 'Clinica Sur')];
        $this->allowed = [11 => 'Clinica Mia', 12 => 'Clinica Sur'];
        $this->withSession([ClinicContext::KEY => ['clinic_id' => 77, 'clinic_name' => 'Otra', 'membership_id' => 1, 'roles' => [], 'permissions' => []]]);

        $this->login()->assertRedirect(route('clinica.seleccionar', absolute: false));
        $this->assertNull(session(ClinicContext::KEY));
    }

    // --- Revalidación y revocación ---------------------------------------------

    public function test_revocacion_en_la_api_se_refleja_en_la_navegacion_siguiente(): void
    {
        $this->memberships = [$this->membership(11, 'Clinica Mia', 'clinic_admin')];
        $this->allowed = [11 => 'Clinica Mia'];
        $this->login();
        $this->get('/clinica/miembros')->assertOk();

        $this->allowed = []; // la API revocó la membresía

        $this->get('/clinica/miembros')->assertRedirect(route('clinica.seleccionar', absolute: false));
        $this->assertNull(session(ClinicContext::KEY));
        $this->get('/clinica/seleccionar')->assertOk()
            ->assertInertia(fn ($p) => $p->component('Clinica/Seleccionar')->where('aviso', EnsureClinicContext::REVOKED_MESSAGE));
    }

    public function test_dashboard_refresca_permisos_y_quita_el_contexto_revocado(): void
    {
        $this->memberships = [$this->membership(11, 'Clinica Mia')];
        $this->allowed = [11 => 'Clinica Mia'];
        $this->login();

        $this->get('/dashboard')->assertOk()
            ->assertInertia(fn ($p) => $p->where('clinic.current.name', 'Clinica Mia'));
        $this->allowed = [];
        // C2: el dashboard no pide datos clínicos; revalida al vencer la ventana de 60 s.
        $this->travel(ClinicContext::REVALIDATE_AFTER_SECONDS + 1)->seconds();
        $this->get('/dashboard')->assertOk()
            ->assertInertia(fn ($p) => $p->where('clinic.current', null)
                ->where('flash.clinicNotice', EnsureClinicContext::REVOKED_MESSAGE));
        $this->assertNull(session(ClinicContext::KEY));
    }

    public function test_api_caida_no_borra_la_seleccion(): void
    {
        $this->memberships = [$this->membership(11, 'Clinica Mia')];
        $this->allowed = [11 => 'Clinica Mia'];
        $this->login();

        $this->down = true;
        $before = count($this->sentTo('/clinic/context'));
        // C2: dentro de la ventana no se revalida; se fuerza el vencimiento para probar la API caída.
        $this->travel(ClinicContext::REVALIDATE_AFTER_SECONDS + 1)->seconds();
        $this->get('/dashboard')->assertOk();
        $this->assertSame($before + 1, count($this->sentTo('/clinic/context')));
        $this->assertSame(11, session(ClinicContext::KEY.'.clinic_id'));
    }

    public function test_rutas_clinicas_sin_membresias_responden_403(): void
    {
        $this->platformRoles = ['platform_admin'];
        $this->login()->assertRedirect(route('dashboard', absolute: false));

        $this->get('/clinica/miembros')->assertForbidden();
    }

    public function test_odontologo_sin_permiso_ve_sin_permiso_en_equipo(): void
    {
        $this->memberships = [$this->membership(11, 'Clinica Mia')];
        $this->allowed = [11 => 'Clinica Mia'];
        $this->login();
        // La API real responde 403 CLINIC_PERMISSION_DENIED a un dentist.
        $this->membersStatus = 403;

        $this->get('/clinica/miembros')->assertForbidden()
            ->assertInertia(fn ($p) => $p->component('Clinica/Miembros')->where('error', 'forbidden'));
        // Sin permiso no es revocación: la clínica sigue elegida.
        $this->assertSame(11, session(ClinicContext::KEY.'.clinic_id'));
    }

    // --- Pantallas heredadas y plataforma ---------------------------------------

    public function test_usuario_clinico_no_accede_a_pantallas_heredadas_ni_a_plataforma(): void
    {
        $this->memberships = [$this->membership(11, 'Clinica Mia')];
        $this->allowed = [11 => 'Clinica Mia'];
        $this->login();

        foreach (['/admin/usuario', '/admin/roles', '/parametros/pais', '/api/menu', '/plataforma/clinicas'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_menu_del_odontologo_no_incluye_plataforma_ni_heredado_y_no_expone_tokens(): void
    {
        $this->memberships = [$this->membership(11, 'Clinica Mia')];
        $this->allowed = [11 => 'Clinica Mia'];
        $this->login();

        $html = $this->get('/dashboard')->assertOk()->getContent();
        $this->assertStringNotContainsString($this->access, $html);
        $this->assertStringNotContainsString('rt-login', $html);
        $this->assertStringContainsString('&quot;isAdmin&quot;:false', $html);
        $this->assertStringContainsString('&quot;menuGrupos&quot;:[]', $html);
        $this->assertStringContainsString('&quot;permissions&quot;:[]', $html);
        // Nunca se pidió el menú heredado por rol.
        $this->assertCount(0, array_filter($this->sent, fn ($c) => str_starts_with($c['path'], '/roles/')));
    }

    public function test_logout_borra_la_clinica_elegida(): void
    {
        $this->memberships = [$this->membership(11, 'Clinica Mia')];
        $this->allowed = [11 => 'Clinica Mia'];
        $this->login();
        $this->assertNotNull(session(ClinicContext::KEY));

        $this->post('/logout');
        $this->assertGuest('web');
        $this->assertNull(session(ClinicContext::KEY));
    }
}
