<?php

namespace Tests\Feature\Clinica;

use App\Http\Helpers\ApiSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProcedimientosControllerTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://api-seguro.test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api_seguro.url' => self::API]);
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    private function actingInClinic(array $permissions): self
    {
        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        $jwt = $b64(['alg' => 'HS256']).'.'.$b64(['sub' => 1, 'authz_version' => 1, 'exp' => now()->getTimestamp() + 900]).'.sig';
        $user = User::factory()->create(['email_verified_at' => now()]);

        return $this->actingAs($user)->withSession([
            ApiSession::ACCESS => $jwt,
            ApiSession::REFRESH => 'rt-1',
            ApiSession::EXPIRES => ApiSession::expirationOf($jwt),
            'user_from_api' => [
                'id' => 1,
                'email' => $user->email,
                'nombre' => 'Ana',
                'apellido' => 'Test',
                'platform_roles' => [],
                'rol' => ['nombre' => 'Usuario'],
                'memberships' => [
                    ['clinic_id' => 7, 'clinic_name' => 'Clínica Norte', 'membership_id' => 10, 'roles' => ['clinic_admin'], 'permissions' => $permissions],
                ],
            ],
            'clinic_context' => [
                'clinic_id' => 7,
                'clinic_name' => 'Clínica Norte',
                'membership_id' => 10,
                'roles' => ['clinic_admin'],
                'permissions' => $permissions,
            ],
            'menu_grupos' => [],
        ]);
    }

    public function test_lista_y_operaciones_envian_metodos_correctos_a_la_api(): void
    {
        $perms = ['clinic.catalog.read', 'clinic.catalog.write'];
        Http::fake([
            self::API.'/clinic/context' => Http::response([
                'clinic_id' => 7,
                'clinic_name' => 'Clínica Norte',
                'membership_id' => 10,
                'roles' => ['clinic_admin'],
                'permissions' => $perms,
            ], 200),
            self::API.'/clinic/procedures' => function (Request $req) {
                if ($req->method() === 'GET') {
                    return Http::response([
                        'procedimientos' => [
                            ['source' => 'global', 'clinic_procedure_id' => null, 'procedure_id' => 1, 'code' => 'consulta', 'name' => 'Consulta', 'global_name' => 'Consulta', 'requires' => 'none', 'default_price' => 150000, 'global_default_price' => 150000, 'result_finding_type_id' => null, 'result_finding_type_name' => null, 'active' => true, 'sort_order' => 10],
                        ],
                        'hallazgos' => [],
                    ], 200);
                }

                return Http::response(['clinic_procedure_id' => 5], 201);
            },
            self::API.'/clinic/procedures/global/1' => Http::response(['source' => 'override'], 200),
            self::API.'/clinic/procedures/5' => Http::response(['source' => 'custom'], 200),
            self::API.'/clinic/procedures/5/status' => Http::response(['id' => 5, 'active' => false], 200),
        ]);

        $perms = ['clinic.catalog.read', 'clinic.catalog.write'];

        $this->actingInClinic($perms)
            ->get('/clinica/procedimientos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinica/Procedimientos/Index')
                ->has('procedimientos', 1)
                ->where('puedeEditar', true));

        $this->actingInClinic($perms)
            ->put('/clinica/procedimientos/global/1', ['default_price' => 210000, 'name' => 'Consulta Clínica'])
            ->assertRedirect();

        $this->actingInClinic($perms)
            ->post('/clinica/procedimientos', [
                'code' => 'laser_propio',
                'name' => 'Láser propio',
                'requires' => 'none',
                'default_price' => 500000,
                'result_finding_type_id' => null,
                'sort_order' => 50,
            ])
            ->assertRedirect();

        $this->actingInClinic($perms)
            ->patch('/clinica/procedimientos/5', [
                'name' => 'Láser propio v2',
                'requires' => 'none',
                'default_price' => 550000,
                'result_finding_type_id' => null,
                'sort_order' => 50,
            ])
            ->assertRedirect();

        $this->actingInClinic($perms)
            ->post('/clinica/procedimientos/5/estado', ['active' => false])
            ->assertRedirect();

        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r->url() === self::API.'/clinic/procedures/global/1' && $r['default_price'] === 210000);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->url() === self::API.'/clinic/procedures' && $r['code'] === 'laser_propio');
        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH' && $r->url() === self::API.'/clinic/procedures/5' && $r['default_price'] === 550000);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->url() === self::API.'/clinic/procedures/5/status' && $r['active'] === false);
    }

    public function test_403_de_la_api_muestra_estado_sin_permiso(): void
    {
        Http::fake([
            self::API.'/clinic/context' => Http::response([
                'clinic_id' => 7,
                'clinic_name' => 'Clínica Norte',
                'membership_id' => 10,
                'roles' => ['receptionist'],
                'permissions' => [],
            ], 200),
            self::API.'/clinic/procedures' => Http::response(['message' => 'Forbidden'], 403),
        ]);

        $this->actingInClinic([])
            ->get('/clinica/procedimientos')
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinica/Procedimientos/Index')
                ->where('puedeEditar', false)
                ->where('error', 'No tenés permiso para consultar los procedimientos de esta clínica.'));
    }
}
