<?php

namespace Tests\Feature\Clinica;

use App\Http\Helpers\ApiSession;
use App\Http\Helpers\ClinicContext;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * H-04, H-05, H-06, H-07, H-11, H-12 — Empleados, selector de personas y rol de recepción.
 */
class EmpleadosTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://api-seguro.test';

    /** @var list<array{method: string, path: string, clinic: ?string, query: array, body: array}> */
    private array $sent = [];

    /** @var array<string, array{0: int, 1: mixed}> */
    private array $routes = [];

    private array $roles = ['clinic_admin'];

    private array $permissions = [
        'clinic.members.read',
        'clinic.patients.read',
        'clinic.patients.create',
        'clinic.patients.update',
        'clinic.professionals.read',
        'clinic.professionals.write',
        'clinic.appointments.read',
        'clinic.appointments.write',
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
            $this->sent[] = [
                'method' => $r->method(),
                'path' => $path,
                'clinic' => $r->header('X-Clinic-Id')[0] ?? null,
                'query' => $query,
                'body' => $r->data(),
            ];
            if ($path === '/clinic/context') {
                return Http::response([
                    'clinic_id' => 11,
                    'clinic_name' => 'Clinica Demo',
                    'membership_id' => 1,
                    'roles' => $this->roles,
                    'permissions' => $this->permissions,
                ]);
            }
            [$status, $body] = $this->routes["{$r->method()} {$path}"] ?? [599, ['message' => 'no simulado']];

            return Http::response($body, $status);
        });

        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        $jwt = $b64(['alg' => 'HS256']).'.'.$b64(['sub' => 4, 'authz_version' => 1, 'exp' => time() + 900]).'.firma';
        $this->actingAs(User::factory()->create())->withSession([
            ApiSession::ACCESS => $jwt,
            ApiSession::REFRESH => 'rt',
            'user_from_api' => [
                'id' => 4,
                'email' => 'd@example.test',
                'nombre' => 'Dana',
                'apellido' => 'D',
                'rol' => null,
                'platform_roles' => [],
                'memberships' => [['clinic_id' => 11, 'clinic_name' => 'Clinica Demo', 'roles' => [['code' => 'clinic_admin', 'name' => 'Admin']]]],
            ],
            ClinicContext::KEY => [
                'clinic_id' => 11,
                'clinic_name' => 'Clinica Demo',
                'membership_id' => 1,
                'roles' => $this->roles,
                'permissions' => $this->permissions,
            ],
        ]);
    }

    public function test_index_lee_formato_estandar_data_total_page_limit(): void
    {
        $this->routes['GET /clinic/employees'] = [200, [
            'data' => [
                [
                    'id' => 1,
                    'employee_code' => 'REC-01',
                    'display_name' => 'Laura Gómez',
                    'status' => 'active',
                    'persona_id' => 10,
                    'membership_id' => null,
                    'persona' => ['id' => 10, 'nombre' => 'Laura', 'apellido' => 'Gómez'],
                ],
            ],
            'total' => 1,
            'page' => 1,
            'limit' => 20,
            'totalPages' => 1,
        ]];
        $this->routes['GET /clinic/members'] = [200, []];

        $this->get('/clinica/empleados')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Clinica/Empleados/Index')
                ->has('empleados', 1)
                ->where('empleados.0.employee_code', 'REC-01')
                ->where('meta.total', 1)
            );
    }

    public function test_update_permite_vincular_persona_id_a_empleado_legado(): void
    {
        $this->routes['PATCH /clinic/employees/5'] = [200, ['id' => 5, 'persona_id' => 12]];

        $this->patch('/clinica/empleados/5', [
            'employee_code' => 'LEG-01',
            'display_name' => 'Legado Uno',
            'persona_id' => 12,
        ])->assertRedirect();

        $patch = collect($this->sent)->firstWhere('path', '/clinic/employees/5');
        $this->assertNotNull($patch);
        $this->assertSame('PATCH', $patch['method']);
        $this->assertSame(12, $patch['body']['persona_id']);
    }

    public function test_estado_reenvia_decision_explicita_revoke_membership(): void
    {
        $this->routes['POST /clinic/employees/3/status'] = [200, ['id' => 3, 'status' => 'inactive', 'membership_revoked' => true]];

        $this->post('/clinica/empleados/3/estado', [
            'status' => 'inactive',
            'revoke_membership' => true,
        ])->assertRedirect();

        $post = collect($this->sent)->firstWhere('path', '/clinic/employees/3/status');
        $this->assertNotNull($post);
        $this->assertSame('inactive', $post['body']['status']);
        $this->assertTrue($post['body']['revoke_membership']);
    }

    public function test_candidatos_reenvia_busqueda_libre_q(): void
    {
        $this->routes['GET /clinic/personas/candidates'] = [200, [
            ['id' => 10, 'nombre' => 'María José', 'apellido' => 'González'],
        ]];

        $this->getJson('/clinica/pacientes/candidatos?q=Gonz%C3%A1lez')
            ->assertOk()
            ->assertJsonCount(1);

        $get = collect($this->sent)->firstWhere('path', '/clinic/personas/candidates');
        $this->assertNotNull($get);
        $this->assertSame('González', $get['query']['q']);
    }

    public function test_recepcion_no_recibe_acceso_a_historia_clinica_ni_empleados(): void
    {
        $this->roles = ['receptionist'];
        $this->permissions = [
            'clinic.patients.read',
            'clinic.patients.create',
            'clinic.patients.update',
            'clinic.professionals.read',
            'clinic.appointments.read',
            'clinic.appointments.write',
            'clinic.appointments.manage_all',
        ];
        $this->routes['GET /clinic/employees'] = [403, ['message' => 'Sin permiso']];
        $this->routes['GET /clinic/patients/1/record'] = [403, ['message' => 'Sin permiso']];
        $this->routes['GET /clinic/patients/1'] = [403, ['message' => 'Sin permiso']];
        $this->routes['GET /clinic/patients/1/consultations'] = [403, ['message' => 'Sin permiso']];

        $this->get('/clinica/empleados')->assertForbidden();
        $this->get('/clinica/pacientes/1')->assertForbidden();
    }

    public function test_n02_plataforma_puede_invitar_y_agregar_rol_recepcion(): void
    {
        session([
            'user_from_api' => [
                'id' => 2,
                'email' => 'admin.plat@odonto-lab.invalid',
                'nombre' => 'Plat',
                'apellido' => 'Admin',
                'rol' => null,
                'platform_roles' => ['platform_admin'],
                'memberships' => [],
            ],
        ]);
        $this->routes['POST /platform/clinics/11/invitations'] = [201, ['id' => 99, 'status' => 'pending']];
        $this->routes['POST /platform/clinics/11/members/7/roles'] = [200, ['membership_id' => 7, 'roles' => ['receptionist']]];

        $this->post('/plataforma/clinicas/11/invitaciones', [
            'email' => 'recep.test@odonto-lab.invalid',
            'nombre' => 'Lucia',
            'apellido' => 'Perez',
            'role_codes' => ['receptionist'],
        ])->assertRedirect();

        $inv = collect($this->sent)->firstWhere('path', '/platform/clinics/11/invitations');
        $this->assertNotNull($inv);
        $this->assertSame(['receptionist'], $inv['body']['role_codes']);

        // También permite los 3 roles en una invitación (max:3)
        $this->post('/plataforma/clinicas/11/invitaciones', [
            'email' => 'multi.test@odonto-lab.invalid',
            'nombre' => 'Ana',
            'apellido' => 'Multi',
            'role_codes' => ['clinic_admin', 'dentist', 'receptionist'],
        ])->assertRedirect();

        // Agregar rol receptionist a miembro existente
        $this->post('/plataforma/clinicas/11/miembros/7/roles', [
            'role_code' => 'receptionist',
        ])->assertRedirect();

        $roleAdd = collect($this->sent)->firstWhere('path', '/platform/clinics/11/members/7/roles');
        $this->assertNotNull($roleAdd);
        $this->assertSame('receptionist', $roleAdd['body']['role_code']);

        // R-04: no permite enviar una invitación sin seleccionar al menos un rol
        $this->post('/plataforma/clinicas/11/invitaciones', [
            'email' => 'sinrol.test@odonto-lab.invalid',
            'role_codes' => [],
        ])->assertSessionHasErrors('role_codes', null, 'invitar');
    }
}
