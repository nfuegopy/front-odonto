<?php

namespace Tests\Feature\Clinica;

use App\Http\Controllers\Clinica\AgendaController;
use App\Http\Helpers\ApiSession;
use App\Http\Helpers\ClinicContext;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * V2/V3 — Pantallas de pacientes, profesionales y agenda sobre la API simulada.
 * Verifica: X-Clinic-Id del contexto, que la clínica nunca viaje en el body, la
 * conversión de hora de Paraguay en el servidor y la traducción de errores.
 */
class PacientesAgendaTest extends TestCase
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

    /** dentist según la matriz aprobada. */
    private const DENTIST = ['clinic.patients.read', 'clinic.patients.update', 'clinic.professionals.read', 'clinic.appointments.read', 'clinic.appointments.write'];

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

    private function sentTo(string $method, string $path): array
    {
        return array_values(array_filter($this->sent, fn ($c) => $c['method'] === $method && $c['path'] === $path));
    }

    private function persona(array $extra = []): array
    {
        return $extra + ['id' => 1, 'nombre' => 'José', 'apellido' => 'Pérez', 'documento_tipo' => 'ci', 'documento_numero' => '1234567',
            'fecha_nacimiento' => null, 'telefono' => null, 'email' => null, 'direccion' => null, 'ciudad' => null, 'status' => 'active'];
    }

    // --- Pacientes --------------------------------------------------------------

    public function test_listado_de_pacientes_usa_la_clinica_del_contexto(): void
    {
        $this->routes['GET /clinic/patients'] = [200, ['data' => [['id' => 7, 'numero_ficha' => 1, 'status' => 'active', 'persona' => $this->persona(), 'responsable' => null]], 'total' => 1, 'page' => 1, 'limit' => 20, 'totalPages' => 1]];

        $this->get('/clinica/pacientes?q=jose')->assertOk()
            ->assertInertia(fn ($p) => $p->component('Clinica/Pacientes/Index')->where('pacientes.0.numero_ficha', 1)
                ->where('puedeCrear', true)->where('puedeEditar', true)->where('puedeCambiarEstado', true));
        $call = $this->sentTo('GET', '/clinic/patients')[0];
        $this->assertSame('11', $call['clinic']);
        $this->assertSame('jose', $call['query']['q']);
    }

    public function test_modulo_sin_migrar_se_muestra_como_en_preparacion(): void
    {
        $this->routes['GET /clinic/patients'] = [503, ['code' => 'CLINIC_MODULE_UNAVAILABLE']];

        $this->get('/clinica/pacientes')->assertStatus(503)
            ->assertInertia(fn ($p) => $p->where('error', 'module_unavailable'));
    }

    public function test_sin_permiso_de_lectura_la_api_decide(): void
    {
        $this->routes['GET /clinic/patients'] = [403, ['code' => 'CLINIC_PERMISSION_DENIED']];
        $this->get('/clinica/pacientes')->assertForbidden()->assertInertia(fn ($p) => $p->where('error', 'forbidden'));
    }

    public function test_alta_de_paciente_no_reenvia_clinic_id_y_limpia_los_datos(): void
    {
        $this->routes['POST /clinic/patients'] = [201, ['id' => 9, 'numero_ficha' => 3]];

        $this->from('/clinica/pacientes')->post('/clinica/pacientes', [
            'clinic_id' => 99,
            'persona' => ['nombre' => ' Ana ', 'apellido' => 'Gómez', 'documento_tipo' => 'ci', 'documento_numero' => '', 'telefono' => '0981 123456'],
        ])->assertRedirect('/clinica/pacientes')->assertSessionHas('success', 'Paciente registrado con ficha N.º 3.');

        $body = $this->sentTo('POST', '/clinic/patients')[0]['body'];
        $this->assertArrayNotHasKey('clinic_id', $body);
        $this->assertSame('Ana', $body['persona']['nombre']);
        $this->assertNull($body['persona']['documento_numero']);
        $this->assertNull($body['persona']['documento_tipo']); // sin número no hay tipo
        $this->assertSame('11', $this->sentTo('POST', '/clinic/patients')[0]['clinic']);
    }

    public function test_alta_con_persona_existente_envia_solo_persona_id(): void
    {
        $this->routes['POST /clinic/patients'] = [201, ['id' => 9, 'numero_ficha' => 4]];
        $this->post('/clinica/pacientes', ['persona_id' => 5])->assertSessionHasNoErrors();
        $body = $this->sentTo('POST', '/clinic/patients')[0]['body'];
        $this->assertSame(5, $body['persona_id']);
        $this->assertArrayNotHasKey('persona', $body);
    }

    public function test_documento_duplicado_muestra_el_mensaje_de_la_api(): void
    {
        $this->routes['POST /clinic/patients'] = [409, ['code' => 'PERSONA_DOCUMENT_EXISTS', 'message' => 'Ya existe una persona con ese documento en esta clínica.']];
        $this->from('/clinica/pacientes')->post('/clinica/pacientes', ['persona' => ['nombre' => 'A', 'apellido' => 'B', 'documento_numero' => '123']])
            ->assertSessionHasErrors(['general' => 'Ya existe una persona con ese documento en esta clínica.']);
    }

    public function test_validacion_local_del_alta(): void
    {
        $this->from('/clinica/pacientes')->post('/clinica/pacientes', ['persona' => ['nombre' => '', 'apellido' => 'B', 'fecha_nacimiento' => '2999-01-01']])
            ->assertSessionHasErrors(['persona.nombre', 'persona.fecha_nacimiento']);
        $this->assertCount(0, $this->sentTo('POST', '/clinic/patients'));
    }

    public function test_alta_y_edicion_rechazan_nombres_con_digitos_o_simbolos_sin_llamar_a_la_api(): void
    {
        $this->routes['POST /clinic/patients'] = [201, ['id' => 9, 'numero_ficha' => 3]];
        $this->routes['PATCH /clinic/patients/7'] = [200, ['id' => 7]];
        $this->from('/clinica/pacientes')->post('/clinica/pacientes', ['persona' => ['nombre' => 'Juan123', 'apellido' => 'Ana@', 'telefono' => '()()()']])
            ->assertSessionHasErrors(['persona.nombre', 'persona.apellido', 'persona.telefono']);
        $this->from('/clinica/pacientes/7')->patch('/clinica/pacientes/7', ['persona' => ['nombre' => 'Pedro!!!', 'apellido' => 'Pérez']])
            ->assertSessionHasErrors(['persona.nombre']);
        $this->assertCount(0, $this->sentTo('POST', '/clinic/patients'));
        $this->assertCount(0, $this->sentTo('PATCH', '/clinic/patients/7'));
    }

    public function test_nombres_legitimos_y_fecha_de_hoy_en_paraguay_se_aceptan(): void
    {
        // 22:30 en Paraguay: "hoy" es el 10/12 aunque en UTC ya sea 11/12.
        \Carbon\CarbonImmutable::setTestNow(\Carbon\CarbonImmutable::parse('2026-12-11 01:30:00', 'UTC'));
        $this->routes['POST /clinic/patients'] = [201, ['id' => 9, 'numero_ficha' => 3]];
        $this->post('/clinica/pacientes', ['persona' => ['nombre' => 'María José', 'apellido' => "O'Connor Ñandutí", 'fecha_nacimiento' => '2026-12-10', 'telefono' => '+595 981 123456']])
            ->assertSessionHasNoErrors();
        $this->assertSame("O'Connor Ñandutí", $this->sentTo('POST', '/clinic/patients')[0]['body']['persona']['apellido']);
        $this->from('/clinica/pacientes')->post('/clinica/pacientes', ['persona' => ['nombre' => 'Ana', 'apellido' => 'B', 'fecha_nacimiento' => '2026-12-11']])
            ->assertSessionHasErrors(['persona.fecha_nacimiento']);
        \Carbon\CarbonImmutable::setTestNow();
    }

    public function test_profesional_con_nombre_invalido_no_se_envia(): void
    {
        $this->routes['POST /clinic/professionals'] = [201, ['id' => 4]];
        $this->from('/clinica/profesionales')->post('/clinica/profesionales', ['persona' => ['nombre' => 'Dra. 123', 'apellido' => 'D'], 'especialidad' => 'odontologia_general'])
            ->assertSessionHasErrors(['persona.nombre']);
        $this->assertCount(0, $this->sentTo('POST', '/clinic/professionals'));
    }

    // --- Profesionales ------------------------------------------------------------

    public function test_editar_profesional_no_envia_campos_que_el_formulario_no_tiene(): void
    {
        $this->routes['PATCH /clinic/professionals/3'] = [200, ['id' => 3]];
        $this->patch('/clinica/profesionales/3', [
            'persona' => ['nombre' => 'Dana', 'apellido' => 'D'], 'especialidad' => 'ortodoncia', 'matricula' => ' m-1 ',
        ])->assertSessionHasNoErrors();
        $body = $this->sentTo('PATCH', '/clinic/professionals/3')[0]['body'];
        $this->assertArrayNotHasKey('fecha_nacimiento', $body['persona']);
        $this->assertArrayNotHasKey('direccion', $body['persona']);
        $this->assertSame('m-1', $body['matricula']);
        $this->assertArrayNotHasKey('status', $body);
    }

    public function test_activar_desactivar_profesional_va_por_su_endpoint(): void
    {
        $this->routes['POST /clinic/professionals/3/status'] = [200, ['id' => 3]];
        $this->post('/clinica/profesionales/3/estado', ['status' => 'inactive'])->assertSessionHas('success', 'Profesional desactivado.');
        $this->assertSame(['status' => 'inactive'], $this->sentTo('POST', '/clinic/professionals/3/status')[0]['body']);
        $this->post('/clinica/profesionales/3/estado', ['status' => 'borrado'])->assertSessionHasErrors('status');
    }

    // --- Matriz de permisos (dentist) ----------------------------------------------

    public function test_odontologo_ve_pacientes_y_puede_editar_datos_pero_no_crear_ni_desactivar(): void
    {
        $this->permissions = self::DENTIST;
        $this->routes['GET /clinic/patients'] = [200, ['data' => [], 'total' => 0, 'page' => 1, 'limit' => 20, 'totalPages' => 0]];
        $this->get('/clinica/pacientes')->assertOk()
            ->assertInertia(fn ($p) => $p->where('puedeCrear', false)->where('puedeEditar', true)->where('puedeCambiarEstado', false));
    }

    public function test_odontologo_que_fuerza_un_alta_recibe_el_403_de_la_api(): void
    {
        $this->permissions = self::DENTIST;
        $this->routes['POST /clinic/patients'] = [403, ['code' => 'CLINIC_PERMISSION_DENIED']];
        $this->from('/clinica/pacientes')->post('/clinica/pacientes', ['persona' => ['nombre' => 'A', 'apellido' => 'B']])
            ->assertSessionHasErrors(['general' => 'Tu rol en esta clínica no permite esta acción.']);
    }

    public function test_odontologo_no_administra_profesionales(): void
    {
        $this->permissions = self::DENTIST;
        $this->routes['GET /clinic/professionals'] = [200, ['data' => []]];
        $this->get('/clinica/profesionales')->assertOk()->assertInertia(fn ($p) => $p->where('puedeEditar', false)->where('miembros', []));
        $this->assertCount(0, $this->sentTo('GET', '/clinic/members'));
    }

    public function test_odontologo_gestiona_la_agenda(): void
    {
        $this->permissions = self::DENTIST;
        $this->routes['GET /clinic/professionals'] = [200, ['data' => []]];
        $this->routes['GET /clinic/appointments'] = [200, []];
        $this->get('/clinica/agenda')->assertOk()->assertInertia(fn ($p) => $p->where('puedeEditar', true));
    }

    // --- Detalle y estado de paciente ---------------------------------------------

    public function test_detalle_de_paciente_con_proximos_turnos_en_hora_local(): void
    {
        $this->routes['GET /clinic/patients/7'] = [200, ['id' => 7, 'numero_ficha' => 1, 'status' => 'active', 'persona' => $this->persona(['fecha_nacimiento' => '2018-04-02']), 'responsable' => null]];
        $this->routes['GET /clinic/appointments'] = [200, [[
            'id' => 1, 'starts_at' => '2027-07-15T12:00:00.000Z', 'ends_at' => '2027-07-15T12:30:00.000Z', 'duracion_min' => 30, 'status' => 'confirmed',
            'motivo' => null, 'cancel_reason' => null, 'paciente' => ['id' => 7], 'profesional' => ['id' => 3, 'nombre' => 'Dana D'],
        ]]];
        $this->get('/clinica/pacientes/7')->assertOk()
            ->assertInertia(fn ($p) => $p->component('Clinica/Pacientes/Show')->where('paciente.persona.fecha_nacimiento', '2018-04-02')
                ->where('turnos.0.hora_inicio', '09:00')->where('verAgenda', true));
        $this->assertSame('7', $this->sentTo('GET', '/clinic/appointments')[0]['query']['paciente_id']);
    }

    public function test_detalle_de_paciente_de_otra_clinica_es_no_encontrado(): void
    {
        $this->routes['GET /clinic/patients/99'] = [404, ['code' => 'PATIENT_NOT_FOUND']];
        $this->get('/clinica/pacientes/99')->assertNotFound()->assertInertia(fn ($p) => $p->where('error', 'not_found'));
    }

    public function test_activar_desactivar_paciente_va_por_su_endpoint_y_la_edicion_no_cambia_estado(): void
    {
        $this->routes['POST /clinic/patients/7/status'] = [200, ['id' => 7]];
        $this->post('/clinica/pacientes/7/estado', ['status' => 'inactive'])->assertSessionHas('success', 'Paciente desactivado.');
        $this->assertSame(['status' => 'inactive'], $this->sentTo('POST', '/clinic/patients/7/status')[0]['body']);

        $this->from('/clinica/pacientes')->patch('/clinica/pacientes/7', ['persona' => ['nombre' => 'A', 'apellido' => 'B'], 'status' => 'inactive'])
            ->assertSessionHasErrors('status');
        $this->assertCount(0, $this->sentTo('PATCH', '/clinic/patients/7'));
    }

    // --- Agenda -------------------------------------------------------------------

    public function test_agenda_del_dia_pide_el_rango_en_hora_de_paraguay_y_convierte_los_turnos(): void
    {
        $this->routes['GET /clinic/professionals'] = [200, ['data' => [['id' => 3, 'persona' => ['nombre' => 'Dana', 'apellido' => 'D'], 'especialidad' => 'ortodoncia']]]];
        $this->routes['GET /clinic/appointments'] = [200, [[
            'id' => 1, 'starts_at' => '2026-12-11T12:00:00.000Z', 'ends_at' => '2026-12-11T12:30:00.000Z', 'duracion_min' => 30,
            'status' => 'scheduled', 'motivo' => null, 'cancel_reason' => null,
            'paciente' => ['id' => 7, 'numero_ficha' => 1, 'nombre' => 'José Pérez'], 'profesional' => ['id' => 3, 'nombre' => 'Dana D', 'especialidad' => 'ortodoncia'],
        ]]];

        $this->get('/clinica/agenda?fecha=2026-12-11')->assertOk()
            ->assertInertia(fn ($p) => $p->component('Clinica/Agenda/Index')
                ->where('turnos.0.fecha', '2026-12-11')->where('turnos.0.hora_inicio', '09:00')->where('turnos.0.hora_fin', '09:30')
                ->where('dias.0.fecha', '2026-12-11')->where('anterior', '2026-12-10'));
        $q = $this->sentTo('GET', '/clinic/appointments')[0]['query'];
        $this->assertSame('2026-12-11T00:00:00-03:00', $q['from']);
        $this->assertSame('2026-12-12T00:00:00-03:00', $q['to']);
    }

    private function turnosDeAgenda(): array
    {
        $t = fn ($id, $h) => ['id' => $id, 'starts_at' => "2026-12-11T{$h}:00:00.000Z", 'ends_at' => "2026-12-11T{$h}:30:00.000Z", 'duracion_min' => 30,
            'status' => 'scheduled', 'motivo' => null, 'cancel_reason' => null,
            'paciente' => ['id' => 7, 'numero_ficha' => 1, 'nombre' => 'Ana Prueba'], 'profesional' => ['id' => 3, 'nombre' => 'Dana D', 'especialidad' => 'general']];

        return [$t(1, '12'), $t(2, '13')];
    }

    public function test_turno_ya_atendido_lleva_a_ver_consulta_con_permiso_clinico(): void
    {
        $this->permissions = ['clinic.appointments.read', 'clinic.appointments.write', 'clinic.records.read', 'clinic.records.write'];
        $this->routes['GET /clinic/professionals'] = [200, ['data' => []]];
        $this->routes['GET /clinic/appointments'] = [200, $this->turnosDeAgenda()];
        $this->routes['GET /clinic/consultations/by-appointments'] = [200, [['turno_id' => 1, 'consulta_id' => 12, 'paciente_id' => 7, 'status' => 'completed']]];
        $this->get('/clinica/agenda?fecha=2026-12-11')->assertOk()
            ->assertInertia(fn ($p) => $p->where('turnos.0.consulta.id', 12)->where('turnos.0.consulta.status', 'completed')->where('turnos.1.consulta', null));
        $this->assertSame('1,2', $this->sentTo('GET', '/clinic/consultations/by-appointments')[0]['query']['ids']);
    }

    public function test_sin_permiso_clinico_la_agenda_no_consulta_atenciones(): void
    {
        $this->routes['GET /clinic/professionals'] = [200, ['data' => []]];
        $this->routes['GET /clinic/appointments'] = [200, $this->turnosDeAgenda()];
        $this->get('/clinica/agenda?fecha=2026-12-11')->assertOk()->assertInertia(fn ($p) => $p->missing('turnos.0.consulta'));
        $this->assertSame([], $this->sentTo('GET', '/clinic/consultations/by-appointments'));
    }

    public function test_si_la_api_de_atenciones_falla_la_agenda_igual_se_muestra(): void
    {
        $this->permissions = ['clinic.appointments.read', 'clinic.records.read'];
        $this->routes['GET /clinic/professionals'] = [200, ['data' => []]];
        $this->routes['GET /clinic/appointments'] = [200, $this->turnosDeAgenda()];
        $this->routes['GET /clinic/consultations/by-appointments'] = [503, ['code' => 'CLINIC_MODULE_UNAVAILABLE']];
        $this->get('/clinica/agenda?fecha=2026-12-11')->assertOk()->assertInertia(fn ($p) => $p->where('turnos.0.consulta', null));
    }

    public function test_semana_empieza_el_lunes(): void
    {
        $this->routes['GET /clinic/professionals'] = [200, ['data' => []]];
        $this->routes['GET /clinic/appointments'] = [200, []];
        $this->get('/clinica/agenda?fecha=2026-12-11&vista=semana')->assertOk()
            ->assertInertia(fn ($p) => $p->where('dias.0.fecha', '2026-12-07')->has('dias', 7));
        $this->assertSame('2026-12-07T00:00:00-03:00', $this->sentTo('GET', '/clinic/appointments')[0]['query']['from']);
    }

    public function test_paraguay_es_utc_menos_3_todo_el_anio(): void
    {
        // Sin horario de verano desde 2024: julio también es -03:00.
        $this->assertSame('2026-07-15T09:00:00-03:00', AgendaController::instante('2026-07-15', '09:00'));
        $this->assertSame('2026-01-15T09:00:00-03:00', AgendaController::instante('2026-01-15', '09:00'));
    }

    public function test_agendar_envia_el_instante_con_offset_y_sin_clinica(): void
    {
        $this->routes['POST /clinic/appointments'] = [201, ['id' => 1]];
        $this->post('/clinica/agenda', ['paciente_id' => 7, 'profesional_id' => 3, 'fecha' => '2026-12-11', 'hora' => '09:00', 'duracion_min' => 30, 'motivo' => ' Control '])
            ->assertSessionHas('success', 'Turno agendado.');
        $body = $this->sentTo('POST', '/clinic/appointments')[0]['body'];
        $this->assertSame('2026-12-11T09:00:00-03:00', $body['starts_at']);
        $this->assertSame('Control', $body['motivo']);
        $this->assertArrayNotHasKey('clinic_id', $body);
    }

    public function test_superposicion_muestra_el_mensaje_de_la_api(): void
    {
        $this->routes['POST /clinic/appointments'] = [409, ['code' => 'APPOINTMENT_OVERLAP_PROFESSIONAL', 'message' => 'El profesional ya tiene un turno en ese horario.']];
        $this->from('/clinica/agenda')->post('/clinica/agenda', ['paciente_id' => 7, 'profesional_id' => 3, 'fecha' => '2026-12-11', 'hora' => '09:00', 'duracion_min' => 30])
            ->assertSessionHasErrors(['general' => 'El profesional ya tiene un turno en ese horario.']);
    }

    public function test_acciones_de_turno_van_a_su_endpoint(): void
    {
        foreach (['confirmar' => 'confirm', 'asistio' => 'attended', 'ausente' => 'no-show'] as $web => $api) {
            $this->routes["POST /clinic/appointments/5/{$api}"] = [200, ['id' => 5]];
            $this->post("/clinica/agenda/5/{$web}")->assertSessionHasNoErrors();
            $this->assertCount(1, $this->sentTo('POST', "/clinic/appointments/5/{$api}"));
        }
        $this->routes['POST /clinic/appointments/5/cancel'] = [200, ['id' => 5]];
        $this->post('/clinica/agenda/5/cancelar', ['motivo' => 'Avisó'])->assertSessionHasNoErrors();
        $this->assertSame(['motivo' => 'Avisó'], $this->sentTo('POST', '/clinic/appointments/5/cancel')[0]['body']);

        $this->routes['POST /clinic/appointments/5/reschedule'] = [200, ['id' => 5]];
        $this->post('/clinica/agenda/5/reprogramar', ['profesional_id' => 3, 'fecha' => '2026-12-12', 'hora' => '10:30', 'duracion_min' => 45])->assertSessionHasNoErrors();
        $this->assertSame('2026-12-12T10:30:00-03:00', $this->sentTo('POST', '/clinic/appointments/5/reschedule')[0]['body']['starts_at']);
    }

    public function test_sin_permiso_de_escritura_no_se_ofrece_editar(): void
    {
        $this->permissions = ['clinic.appointments.read', 'clinic.professionals.read'];
        $this->routes['GET /clinic/professionals'] = [200, ['data' => []]];
        $this->routes['GET /clinic/appointments'] = [200, []];
        $this->get('/clinica/agenda')->assertOk()->assertInertia(fn ($p) => $p->where('puedeEditar', false));
    }

    public function test_menu_muestra_los_modulos_segun_permisos(): void
    {
        $this->permissions = ['clinic.appointments.read'];
        $this->get('/dashboard')->assertOk()
            ->assertInertia(fn ($p) => $p->where('clinic.current.permissions', ['clinic.appointments.read']));
    }

    // --- V3b: alcance de agenda, horarios y configuración -------------------------

    private function agendaBase(): void
    {
        $this->routes['GET /clinic/professionals'] = [200, ['data' => [
            ['id' => 3, 'persona' => ['nombre' => 'Dana', 'apellido' => 'D'], 'especialidad' => 'ortodoncia'],
            ['id' => 8, 'persona' => ['nombre' => 'Otro', 'apellido' => 'Dr'], 'especialidad' => 'endodoncia'],
        ]]];
        $this->routes['GET /clinic/appointments'] = [200, []];
    }

    public function test_odontologo_con_agenda_propia_solo_ve_su_ficha(): void
    {
        $this->permissions = self::DENTIST;
        $this->agendaBase();
        $this->routes['GET /clinic/appointments/scope'] = [200, ['alcance' => 'propio', 'profesional' => ['id' => 3, 'nombre' => 'Dana D'], 'puede_excepciones' => false]];

        $this->get('/clinica/agenda?profesional=8')->assertOk()->assertInertia(fn ($p) => $p
            ->where('alcance.tipo', 'propio')->where('profesionalId', 3)->has('profesionales', 1)
            ->where('profesionales.0.id', 3)->where('puedeExcepciones', false)->where('puedeConfigurar', false));
        // Pide SU agenda aunque la URL diga otro profesional (la API igual lo forzaría).
        $this->assertSame('3', $this->sentTo('GET', '/clinic/appointments')[0]['query']['profesional_id']);
    }

    public function test_odontologo_sin_ficha_vinculada_no_ve_profesionales(): void
    {
        $this->permissions = self::DENTIST;
        $this->agendaBase();
        $this->routes['GET /clinic/appointments/scope'] = [200, ['alcance' => 'sin_ficha', 'profesional' => null, 'puede_excepciones' => false]];
        $this->get('/clinica/agenda')->assertOk()->assertInertia(fn ($p) => $p->where('alcance.tipo', 'sin_ficha')->where('profesionales', []));
    }

    public function test_admin_ve_toda_la_agenda_y_configura(): void
    {
        $this->permissions[] = 'clinic.settings.write';
        $this->agendaBase();
        $this->routes['GET /clinic/appointments/scope'] = [200, ['alcance' => 'clinica', 'profesional' => null, 'puede_excepciones' => true]];
        $this->routes['GET /clinic/agenda-settings'] = [200, ['default_duration_min' => 20, 'slot_step_min' => 10, 'configured' => true]];
        $this->get('/clinica/agenda')->assertOk()->assertInertia(fn ($p) => $p
            ->where('alcance.tipo', 'clinica')->has('profesionales', 2)->where('puedeExcepciones', true)
            ->where('puedeConfigurar', true)->where('configuracion.default_duration_min', 20));
    }

    public function test_api_sin_endpoints_nuevos_la_agenda_sigue_funcionando(): void
    {
        $this->agendaBase(); // scope y agenda-settings sin simular → la API responde error
        $this->get('/clinica/agenda')->assertOk()->assertInertia(fn ($p) => $p
            ->where('alcance', null)->where('configuracion.default_duration_min', 30)->has('profesionales', 2));
    }

    public function test_disponibilidad_devuelve_las_horas_libres(): void
    {
        $this->routes['GET /clinic/appointments/availability'] = [200, ['configurado' => true, 'duracion_min' => 20, 'horarios' => [['hora' => '08:00', 'starts_at' => 'x'], ['hora' => '08:10', 'starts_at' => 'y']]]];
        $this->getJson('/clinica/agenda/disponibilidad?profesional_id=3&fecha=2027-03-08&duracion_min=20')->assertOk()
            ->assertExactJson(['configurado' => true, 'duracion_min' => 20, 'horarios' => [['hora' => '08:00'], ['hora' => '08:10']]]);
        $q = $this->sentTo('GET', '/clinic/appointments/availability')[0]['query'];
        $this->assertSame(['profesional_id' => '3', 'fecha' => '2027-03-08', 'duracion_min' => '20'], $q);
    }

    public function test_disponibilidad_sin_modulo_o_de_otro_profesional(): void
    {
        $this->routes['GET /clinic/appointments/availability'] = [404, []];
        $this->getJson('/clinica/agenda/disponibilidad?profesional_id=3&fecha=2027-03-08')->assertOk()->assertJson(['no_disponible' => true, 'horarios' => []]);
        $this->routes['GET /clinic/appointments/availability'] = [403, ['code' => 'APPOINTMENT_SCOPE_DENIED']];
        $this->getJson('/clinica/agenda/disponibilidad?profesional_id=8&fecha=2027-03-08')->assertForbidden();
    }

    public function test_excepcion_de_horario_solo_se_envia_si_se_pide(): void
    {
        $this->routes['POST /clinic/appointments'] = [201, ['id' => 1]];
        $base = ['paciente_id' => 7, 'profesional_id' => 3, 'fecha' => '2027-03-08', 'hora' => '19:00', 'duracion_min' => 30];
        $this->post('/clinica/agenda', $base)->assertSessionHasNoErrors();
        $this->post('/clinica/agenda', $base + ['fuera_de_horario' => true])->assertSessionHasNoErrors();
        $calls = $this->sentTo('POST', '/clinic/appointments');
        $this->assertArrayNotHasKey('fuera_de_horario', $calls[0]['body']);
        $this->assertTrue($calls[1]['body']['fuera_de_horario']);
    }

    public function test_fuera_de_horario_muestra_el_mensaje_de_la_api(): void
    {
        $this->routes['POST /clinic/appointments'] = [422, ['code' => 'APPOINTMENT_OUTSIDE_SCHEDULE', 'message' => 'El horario está fuera de la atención configurada para el profesional.']];
        $this->from('/clinica/agenda')->post('/clinica/agenda', ['paciente_id' => 7, 'profesional_id' => 3, 'fecha' => '2027-03-08', 'hora' => '07:00', 'duracion_min' => 30])
            ->assertSessionHasErrors(['general' => 'El horario está fuera de la atención configurada para el profesional.']);
    }

    public function test_turno_ajeno_para_el_odontologo_es_no_encontrado(): void
    {
        $this->permissions = self::DENTIST;
        $this->routes['POST /clinic/appointments/9/confirm'] = [404, ['code' => 'APPOINTMENT_NOT_FOUND']];
        $this->from('/clinica/agenda')->post('/clinica/agenda/9/confirmar')
            ->assertSessionHasErrors(['general' => 'El registro ya no existe en esta clínica.']);
    }

    public function test_configuracion_de_agenda_usa_put(): void
    {
        $this->routes['PUT /clinic/agenda-settings'] = [200, ['default_duration_min' => 45]];
        $this->post('/clinica/agenda/configuracion', ['default_duration_min' => 45, 'slot_step_min' => 15])->assertSessionHas('success');
        $this->assertSame(['default_duration_min' => 45, 'slot_step_min' => 15], $this->sentTo('PUT', '/clinic/agenda-settings')[0]['body']);
        $this->post('/clinica/agenda/configuracion', ['default_duration_min' => 45, 'slot_step_min' => 7])->assertSessionHasErrors('slot_step_min');
    }

    public function test_horario_semanal_se_lee_y_se_reemplaza(): void
    {
        $this->routes['GET /clinic/professionals/3/schedule'] = [200, ['profesional_id' => 3, 'bloques' => [['dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '12:00']], 'disponible' => true]];
        $this->getJson('/clinica/profesionales/3/horario')->assertOk()
            ->assertExactJson(['bloques' => [['dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '12:00']], 'disponible' => true]);

        $this->routes['PUT /clinic/professionals/3/schedule'] = [200, []];
        $bloques = [['dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '12:00'], ['dia_semana' => 1, 'hora_inicio' => '14:00', 'hora_fin' => '18:00']];
        $this->post('/clinica/profesionales/3/horario', ['bloques' => $bloques])->assertSessionHas('success', 'Horario de atención guardado.');
        $this->assertSame(['bloques' => $bloques], $this->sentTo('PUT', '/clinic/professionals/3/schedule')[0]['body']);
        $this->post('/clinica/profesionales/3/horario', ['bloques' => [['dia_semana' => 9, 'hora_inicio' => '8', 'hora_fin' => '12:00']]])
            ->assertSessionHasErrors(['bloques.0.dia_semana', 'bloques.0.hora_inicio']);
    }

    public function test_horario_sin_modulo_migrado(): void
    {
        $this->routes['GET /clinic/professionals/3/schedule'] = [503, ['code' => 'CLINIC_MODULE_UNAVAILABLE']];
        $this->getJson('/clinica/profesionales/3/horario')->assertOk()->assertJson(['disponible' => false]);
    }

    public function test_las_consultas_auxiliares_no_consumen_el_mensaje_de_exito(): void
    {
        // Carrera vista en el navegador: la búsqueda de coincidencias llegaba entre el POST y
        // la página siguiente y se llevaba el flash "registrado".
        $this->routes['POST /clinic/professionals'] = [201, ['id' => 9]];
        $this->routes['GET /clinic/personas/candidates'] = [200, []];
        $this->post('/clinica/profesionales', ['persona' => ['nombre' => 'A', 'apellido' => 'B'], 'especialidad' => 'otra']);
        $this->getJson('/clinica/pacientes/candidatos?nombre=A&apellido=B')->assertOk();
        $this->routes['GET /clinic/professionals'] = [200, ['data' => []]];
        $this->get('/clinica/profesionales')->assertInertia(fn ($p) => $p->where('flash.success', 'Profesional registrado.'));
    }

    // --- Multirrol en la misma clínica (dentist + clinic_admin) ---------------------

    private const AMBOS = [
        'clinic.appointments.manage_all', 'clinic.appointments.override_schedule', 'clinic.appointments.read', 'clinic.appointments.write',
        'clinic.members.read', 'clinic.patients.create', 'clinic.patients.manage', 'clinic.patients.read', 'clinic.patients.update',
        'clinic.professionals.read', 'clinic.professionals.write', 'clinic.settings.write',
    ];

    public function test_odontologo_administrador_ve_todas_las_funciones_permitidas(): void
    {
        $this->permissions = self::AMBOS;
        $this->routes['GET /clinic/patients'] = [200, ['data' => [], 'total' => 0, 'page' => 1, 'limit' => 20, 'totalPages' => 0]];
        $this->get('/clinica/pacientes')->assertOk()
            ->assertInertia(fn ($p) => $p->where('puedeCrear', true)->where('puedeEditar', true)->where('puedeCambiarEstado', true)
                ->where('clinic.current.permissions', self::AMBOS));
        $this->routes['GET /clinic/members'] = [200, []];
        $this->get('/clinica/miembros')->assertOk();
    }

    public function test_odontologo_administrador_ve_toda_la_agenda_y_su_ficha_propia(): void
    {
        $this->permissions = self::AMBOS;
        $this->agendaBase();
        $this->routes['GET /clinic/appointments/scope'] = [200, ['alcance' => 'clinica', 'profesional' => ['id' => 3, 'nombre' => 'Dana D'], 'puede_excepciones' => true]];
        $this->get('/clinica/agenda')->assertOk()->assertInertia(fn ($p) => $p
            ->where('alcance.tipo', 'clinica')->where('alcance.profesional.id', 3)
            ->has('profesionales', 2)->where('profesionalId', null)->where('puedeConfigurar', true));
        // "Mis turnos" = filtro voluntario por su ficha, sin perder el resto.
        $this->get('/clinica/agenda?profesional=3')->assertOk()->assertInertia(fn ($p) => $p->where('profesionalId', 3)->has('profesionales', 2));
    }
}
