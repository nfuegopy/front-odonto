<?php

namespace Tests\Feature\Plataforma;

use App\Http\Helpers\ApiSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * INV-1 + miembros desde Plataforma → Clínicas → detalle. API simulada.
 */
class PersonalInvitacionesTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array{method: string, path: string, body: array, bearer: ?string}> */
    private array $sent = [];

    private string $access;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api_seguro.url' => 'http://api-seguro.test']);
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    private function loginAs(array $platformRoles): void
    {
        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        $this->access = $b64(['alg' => 'HS256']).'.'.$b64(['sub' => 1, 'authz_version' => 1, 'exp' => time() + 900]).'.firma';
        $this->actingAs(User::factory()->create())->withSession([
            ApiSession::ACCESS => $this->access,
            ApiSession::REFRESH => 'rt-1',
            ApiSession::EXPIRES => ApiSession::expirationOf($this->access),
            'user_from_api' => ['id' => 1, 'email' => 'a@example.test', 'nombre' => 'A', 'apellido' => 'B', 'rol' => null, 'platform_roles' => $platformRoles],
            'menu_grupos' => [],
        ]);
    }

    /** @param array<string, callable> $routes */
    private function fakeApi(array $routes): void
    {
        Http::fake(function (Request $r) use ($routes) {
            $path = '/'.ltrim((string) parse_url($r->url(), PHP_URL_PATH), '/');
            $auth = $r->header('Authorization')[0] ?? null;
            $this->sent[] = ['method' => $r->method(), 'path' => $path, 'body' => $r->method() === 'GET' ? [] : ($r->data() ?? []), 'bearer' => $auth ? Str::after($auth, 'Bearer ') : null];
            $key = $r->method().' '.$path;

            return isset($routes[$key]) ? $routes[$key]($r) : Http::response(['message' => 'no simulado'], 599);
        });
    }

    public function test_estado_requiere_administrador_de_plataforma(): void
    {
        $this->loginAs([]);
        $this->post('/plataforma/clinicas/11/estado', ['status' => 'active'])->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_estado_solo_envia_la_decision_explicita(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi(['POST /platform/clinics/11/status' => fn () => Http::response(['status' => 'disabled'])]);
        $this->post('/plataforma/clinicas/11/estado', ['status' => 'disabled', 'clinic_id' => 13])->assertSessionHas('success');
        $this->assertSame(['status' => 'disabled'], $this->sent[0]['body']);
    }

    private function clinic(): array
    {
        return ['id' => 11, 'name' => 'Clinica Mia', 'code' => 'mia', 'status' => 'active', 'created_at' => '2026-12-07T15:00:00Z', 'updated_at' => '2026-12-07T15:00:00Z'];
    }

    public function test_el_detalle_muestra_personal_e_invitaciones_con_campos_publicos(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi([
            'GET /platform/clinics/11' => fn () => Http::response($this->clinic()),
            'GET /platform/clinics/11/members' => fn () => Http::response([[
                'membership_id' => 5, 'status' => 'active', 'secreto' => 'x',
                'user' => ['id' => 2, 'email' => 'bruno@example.test', 'nombre' => 'Bruno', 'apellido' => 'Activo', 'password' => 'x'],
                'roles' => [['code' => 'dentist', 'name' => 'Odontólogo', 'status' => 'active']],
            ]]),
            'GET /platform/clinics/11/invitations' => fn () => Http::response([[
                'id' => 3, 'email' => 'nueva@example.test', 'status' => 'pending', 'roles' => ['clinic_admin'], 'expires_at' => '2026-12-09T15:00:00Z', 'resend_count' => 0, 'token_hash' => 'x',
            ]]),
        ]);

        $this->get('/plataforma/clinicas/11')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Plataforma/Clinicas/Show')
            ->where('miembros', [['membership_id' => 5, 'nombre' => 'Bruno Activo', 'email' => 'bruno@example.test', 'status' => 'active', 'roles' => [['code' => 'dentist', 'name' => 'Odontólogo', 'status' => 'active']]]])
            ->where('invitaciones', [['id' => 3, 'email' => 'nueva@example.test', 'status' => 'pending', 'roles' => ['clinic_admin'], 'expires_at' => '2026-12-09T15:00:00Z', 'resend_count' => 0]])
            ->where('staffError', null));
    }

    public function test_si_falla_el_personal_la_clinica_igual_se_muestra(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi([
            'GET /platform/clinics/11' => fn () => Http::response($this->clinic()),
            'GET /platform/clinics/11/members' => fn () => Http::response(['message' => 'x'], 503),
        ]);
        $this->get('/plataforma/clinicas/11')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('clinica.name', 'Clinica Mia')->where('miembros', [])->where('staffError', 'unavailable'));
    }

    public function test_invitar_envia_la_clinica_de_la_ruta_y_roles_al_api(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi(['POST /platform/clinics/11/invitations' => fn () => Http::response(['id' => 3, 'email_sent' => true], 201)]);

        $this->from('/plataforma/clinicas/11')
            ->post('/plataforma/clinicas/11/invitaciones', ['email' => ' Nueva@Example.TEST ', 'nombre' => ' Nora ', 'apellido' => 'Nueva', 'role_codes' => ['clinic_admin', 'dentist'], 'clinic_id' => 99])
            ->assertRedirect('/plataforma/clinicas/11')
            ->assertSessionHas('success', 'Invitación enviada a nueva@example.test.');

        $this->assertSame(['email' => 'nueva@example.test', 'role_codes' => ['clinic_admin', 'dentist'], 'nombre' => 'Nora', 'apellido' => 'Nueva'], $this->sent[0]['body']);
        $this->assertSame($this->access, $this->sent[0]['bearer']);
    }

    public function test_invitar_rechaza_nombres_con_digitos_y_acepta_vacios_o_legitimos(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi(['POST /platform/clinics/11/invitations' => fn () => Http::response(['id' => 3, 'email_sent' => true], 201)]);
        $this->from('/plataforma/clinicas/11')
            ->post('/plataforma/clinicas/11/invitaciones', ['email' => 'a@example.test', 'nombre' => 'Nora2', 'apellido' => 'Nu#eva', 'role_codes' => ['dentist']])
            ->assertSessionHasErrorsIn('invitar', ['nombre', 'apellido']);
        $this->assertSame([], $this->sent);
        $this->from('/plataforma/clinicas/11')
            ->post('/plataforma/clinicas/11/invitaciones', ['email' => 'b@example.test', 'nombre' => '', 'apellido' => '', 'role_codes' => ['dentist']])
            ->assertSessionHasNoErrors();
        $this->from('/plataforma/clinicas/11')
            ->post('/plataforma/clinicas/11/invitaciones', ['email' => 'c@example.test', 'nombre' => 'José', 'apellido' => 'Núñez-Gómez', 'role_codes' => ['dentist']])
            ->assertSessionHasNoErrors();
        $this->assertCount(2, $this->sent);
    }

    public function test_invitar_informa_si_el_correo_no_se_envio(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi(['POST /platform/clinics/11/invitations' => fn () => Http::response(['id' => 3, 'email_sent' => false], 201)]);
        $this->from('/plataforma/clinicas/11')->post('/plataforma/clinicas/11/invitaciones', ['email' => 'a@example.test', 'role_codes' => ['dentist']])
            ->assertSessionHas('success', 'La invitación se creó, pero el correo no pudo enviarse. Podés reenviarla.');
    }

    public function test_conflictos_del_api_se_muestran_en_el_formulario(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi(['POST /platform/clinics/11/invitations' => fn () => Http::response(['message' => 'La cuenta ya es miembro de esta clínica.'], 409)]);
        $this->from('/plataforma/clinicas/11')->post('/plataforma/clinicas/11/invitaciones', ['email' => 'bruno@example.test', 'role_codes' => ['dentist']])
            ->assertSessionHasErrorsIn('invitar', ['email' => 'La cuenta ya es miembro de esta clínica.']);
    }

    public function test_validacion_local_y_permisos_no_llaman_al_api(): void
    {
        $this->fakeApi([]);
        $this->loginAs(['platform_admin']);
        $this->from('/plataforma/clinicas/11')->post('/plataforma/clinicas/11/invitaciones', ['email' => 'no-correo', 'role_codes' => ['platform_admin']])
            ->assertSessionHasErrorsIn('invitar', ['email', 'role_codes.0']);
        $this->post('/plataforma/clinicas/11/invitaciones', ['email' => 'a@example.test', 'role_codes' => []])->assertSessionHasErrorsIn('invitar', ['role_codes']);
        $this->assertSame([], $this->sent);

        $this->loginAs([]);
        $this->post('/plataforma/clinicas/11/invitaciones', ['email' => 'a@example.test', 'role_codes' => ['dentist']])->assertForbidden();
        $this->post('/plataforma/clinicas/11/miembros/5/revocar')->assertForbidden();
        $this->assertSame([], $this->sent);
    }

    public function test_reenviar_revocar_y_revocar_miembro_llaman_a_su_endpoint(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi([
            'POST /platform/clinics/11/invitations/3/resend' => fn () => Http::response(['id' => 3]),
            'POST /platform/clinics/11/invitations/3/revoke' => fn () => Http::response(['id' => 3]),
            'POST /platform/clinics/11/members/5/revoke' => fn () => Http::response(['membership_id' => 5, 'status' => 'revoked']),
        ]);
        $this->from('/plataforma/clinicas/11')->post('/plataforma/clinicas/11/invitaciones/3/reenviar')->assertSessionHas('success', 'Invitación reenviada.');
        $this->from('/plataforma/clinicas/11')->post('/plataforma/clinicas/11/invitaciones/3/revocar')->assertSessionHas('success', 'Invitación revocada.');
        $this->from('/plataforma/clinicas/11')->post('/plataforma/clinicas/11/miembros/5/revocar')
            ->assertSessionHas('success', 'Acceso revocado. La persona ya no puede operar en esta clínica.');
        $this->assertSame(['/platform/clinics/11/invitations/3/resend', '/platform/clinics/11/invitations/3/revoke', '/platform/clinics/11/members/5/revoke'], array_column($this->sent, 'path'));
    }

    public function test_errores_de_acciones_de_personal(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi([
            'POST /platform/clinics/11/members/77/revoke' => fn () => Http::response(['message' => 'Miembro no encontrado en esta clínica.'], 404),
            'POST /platform/clinics/11/invitations/3/resend' => fn () => Http::response(['message' => 'Esperá un minuto antes de reenviar.'], 409),
        ]);
        $this->from('/plataforma/clinicas/11')->post('/plataforma/clinicas/11/miembros/77/revocar')
            ->assertSessionHasErrorsIn('personal', ['general' => 'El recurso ya no existe en esta clínica.']);
        $this->from('/plataforma/clinicas/11')->post('/plataforma/clinicas/11/invitaciones/3/reenviar')
            ->assertSessionHasErrorsIn('personal', ['general' => 'Esperá un minuto antes de reenviar.']);
        $this->post('/plataforma/clinicas/abc/miembros/5/revocar')->assertNotFound();
    }

    // --- Multirrol: agregar/quitar un rol a un miembro existente ------------------

    public function test_agregar_rol_a_un_miembro_existente_sin_otra_cuenta(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi(['POST /platform/clinics/11/members/5/roles' => fn () => Http::response(['membership_id' => 5])]);

        $this->from('/plataforma/clinicas/11')->post('/plataforma/clinicas/11/miembros/5/roles', ['role_code' => 'clinic_admin'])
            ->assertRedirect('/plataforma/clinicas/11')
            ->assertSessionHas('success', 'Rol agregado. Los permisos cambian desde la próxima acción de la persona.');
        $call = collect($this->sent)->firstWhere('path', '/platform/clinics/11/members/5/roles');
        $this->assertSame(['role_code' => 'clinic_admin'], $call['body']);
        $this->assertSame($this->access, $call['bearer']);
    }

    public function test_un_rol_creado_en_plataforma_se_ofrece_y_se_asigna(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi([
            'GET /platform/clinics/11' => fn () => Http::response($this->clinic()),
            'GET /platform/clinics/11/members' => fn () => Http::response([]),
            'GET /platform/clinics/11/invitations' => fn () => Http::response([]),
            'GET /platform/roles' => fn () => Http::response(['roles' => [['id' => 9, 'code' => 'medico', 'name' => 'Médico', 'permissions' => []]], 'permissions' => []]),
            'POST /platform/clinics/11/members/5/roles' => fn () => Http::response(['membership_id' => 5]),
        ]);
        $this->get('/plataforma/clinicas/11')->assertInertia(fn (Assert $p) => $p->where('roles', [['code' => 'medico', 'name' => 'Médico']]));
        $this->from('/plataforma/clinicas/11')->post('/plataforma/clinicas/11/miembros/5/roles', ['role_code' => 'medico'])->assertSessionHas('success');
    }

    public function test_no_se_asignan_roles_fuera_del_catalogo(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi([]);
        $this->from('/plataforma/clinicas/11')->post('/plataforma/clinicas/11/miembros/5/roles', ['role_code' => 'staff_future'])
            ->assertSessionHasErrors('role_code');
        $this->post('/plataforma/clinicas/11/miembros/5/roles/platform_admin/quitar')->assertNotFound();
        $this->assertCount(0, $this->sent);
    }

    public function test_quitar_rol_y_mensaje_si_es_el_ultimo(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi([
            'POST /platform/clinics/11/members/5/roles/clinic_admin/revoke' => fn () => Http::response(['membership_id' => 5]),
            'POST /platform/clinics/11/members/5/roles/dentist/revoke' => fn () => Http::response(['code' => 'MEMBERSHIP_LAST_ROLE', 'message' => 'Es el único rol activo del miembro. Para quitarlo, revocá el acceso completo.'], 409),
        ]);
        $this->from('/plataforma/clinicas/11')->post('/plataforma/clinicas/11/miembros/5/roles/clinic_admin/quitar')
            ->assertSessionHas('success', 'Rol quitado. Los demás roles de la persona se mantienen.');
        $this->from('/plataforma/clinicas/11')->post('/plataforma/clinicas/11/miembros/5/roles/dentist/quitar')
            ->assertSessionHasErrorsIn('personal', ['general' => 'Es el único rol activo del miembro. Para quitarlo, revocá el acceso completo.']);
    }

    public function test_solo_platform_admin_gestiona_roles(): void
    {
        $this->loginAs([]);
        $this->fakeApi([]);
        $this->post('/plataforma/clinicas/11/miembros/5/roles', ['role_code' => 'clinic_admin'])->assertForbidden();
        $this->assertCount(0, $this->sent);
    }
}
