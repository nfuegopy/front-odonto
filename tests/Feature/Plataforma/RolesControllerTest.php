<?php

namespace Tests\Feature\Plataforma;

use App\Http\Helpers\ApiSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RolesControllerTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'http://api-seguro.test/platform/roles';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api_seguro.url' => 'http://api-seguro.test']);
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    private function login(array $platformRoles = ['platform_admin']): void
    {
        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        $jwt = $b64(['alg' => 'HS256']).'.'.$b64(['sub' => 1, 'authz_version' => 1, 'exp' => time() + 900]).'.firma';
        $this->actingAs(User::factory()->create())->withSession([
            ApiSession::ACCESS => $jwt,
            ApiSession::REFRESH => 'rt-1',
            ApiSession::EXPIRES => ApiSession::expirationOf($jwt),
            'user_from_api' => ['id' => 1, 'email' => 'a@example.test', 'nombre' => 'A', 'apellido' => 'B', 'rol' => null, 'platform_roles' => $platformRoles],
            'menu_grupos' => [],
        ]);
    }

    private function datos(array $extra = []): array
    {
        return $extra + ['name' => 'Médico', 'description' => '', 'permission_codes' => ['clinic.patients.read']];
    }

    public function test_solo_platform_admin(): void
    {
        $this->login([]);
        Http::fake();
        $this->get('/plataforma/roles')->assertForbidden();
        $this->post('/plataforma/roles', $this->datos())->assertForbidden();
        $this->patch('/plataforma/roles/1', $this->datos())->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_lista_roles_y_permisos_con_campos_publicos(): void
    {
        $this->login();
        $rol = ['id' => 5, 'code' => 'medico', 'name' => 'Médico', 'description' => null, 'base' => false, 'permissions' => ['clinic.patients.read'], 'members' => 2];
        Http::fake([self::URL => Http::response([
            'roles' => [$rol + ['interno' => 'x']],
            'permissions' => [['code' => 'clinic.patients.read', 'name' => 'Ver pacientes', 'description' => null, 'requires' => []]],
        ])]);

        $this->get('/plataforma/roles')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Plataforma/Roles/Index')
            ->where('roles', [$rol])
            ->where('permisos.0.name', 'Ver pacientes')
            ->where('error', null));
    }

    public function test_api_caida_muestra_estado_no_disponible(): void
    {
        $this->login();
        Http::fake([self::URL => Http::response([], 500)]);
        $this->get('/plataforma/roles')->assertStatus(503)
            ->assertInertia(fn (Assert $p) => $p->where('error', 'unavailable'));
    }

    public function test_crea_y_edita_sin_enviar_el_codigo(): void
    {
        $this->login();
        Http::fake([self::URL => Http::response(['id' => 5], 201), self::URL.'/5' => Http::response(['id' => 5])]);

        $this->from('/plataforma/roles')->post('/plataforma/roles', $this->datos(['code' => 'platform_admin']))
            ->assertRedirect('/plataforma/roles')->assertSessionHas('success');
        $this->from('/plataforma/roles')->patch('/plataforma/roles/5', $this->datos(['name' => 'Médica']))
            ->assertSessionHas('success');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && ! array_key_exists('code', $r->data()) && $r['name'] === 'Médico');
        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH' && $r->url() === self::URL.'/5' && $r['name'] === 'Médica');
    }

    public function test_valida_antes_de_llamar_a_la_api(): void
    {
        $this->login();
        Http::fake();
        $this->post('/plataforma/roles', ['name' => 'ab', 'permission_codes' => []])
            ->assertSessionHasErrors(['name', 'permission_codes']);
        Http::assertNothingSent();
    }

    public function test_los_errores_de_la_api_llegan_a_su_campo(): void
    {
        $this->login();
        Http::fake([
            self::URL => Http::response(['code' => 'CLINIC_ROLE_DUPLICATED', 'message' => 'Ya existe un rol con ese nombre.'], 409),
            self::URL.'/5' => Http::response(['code' => 'CLINIC_PERMISSION_DEPENDENCY', 'message' => 'Falta "Ver pacientes".'], 400),
        ]);
        $this->post('/plataforma/roles', $this->datos())
            ->assertSessionHasErrors(['name' => 'Ya existe un rol con ese nombre.']);
        $this->patch('/plataforma/roles/5', $this->datos())
            ->assertSessionHasErrors(['permission_codes' => 'Falta "Ver pacientes".']);
    }
}
