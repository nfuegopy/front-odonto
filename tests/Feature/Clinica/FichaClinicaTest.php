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
 * V4 — Ficha clínica sobre la API simulada: permisos clínicos, hora de Paraguay, sin caché,
 * validación local y traducción de errores de autoría.
 */
class FichaClinicaTest extends TestCase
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

    private function fichaApi(): array
    {
        return [
            'paciente' => ['id' => 7, 'numero_ficha' => 2, 'status' => 'active', 'nombre' => 'Ana', 'apellido' => 'Prueba', 'fecha_nacimiento' => '2018-04-02'],
            'antecedentes' => ['condiciones' => ['anticoagulantes'], 'alergias' => 'Penicilina', 'medicacion' => null, 'otros' => null],
            'consultas' => [[
                'id' => 3, 'fecha_atencion' => '2027-07-15T12:00:00.000Z', 'motivo' => 'Dolor', 'evolucion' => null, 'observaciones' => null,
                'status' => 'in_progress', 'turno_id' => 49, 'void_reason' => null, 'profesional' => ['id' => 34, 'nombre' => 'Dana'], 'es_autor' => true,
            ]],
            'profesional_propio' => ['id' => 34],
            'turnos_atendibles' => [['id' => 50, 'starts_at' => '2026-12-10T14:00:00.000Z', 'status' => 'confirmed']],
        ];
    }

    public function test_la_ficha_se_muestra_en_hora_de_paraguay_y_sin_cache(): void
    {
        $this->permissions = ['clinic.records.read', 'clinic.records.write', 'clinic.patients.read'];
        $this->routes['GET /clinic/patients/7/clinical-record'] = [200, $this->fichaApi()];
        $res = $this->get('/clinica/pacientes/7/ficha?turno=50')->assertOk()
            ->assertInertia(fn ($p) => $p->component('Clinica/Pacientes/Ficha')
                ->where('ficha.consultas.0.fecha', '2027-07-15')->where('ficha.consultas.0.hora', '09:00')
                ->where('ficha.turnos_atendibles.0.hora', '11:00')->where('turnoSugerido', 50)->where('puedeEscribir', true));
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        $this->assertSame('11', $this->sentTo('GET', '/clinic/patients/7/clinical-record')[0]['clinic']);
    }

    public function test_ver_consulta_desde_la_agenda_resalta_la_consulta(): void
    {
        $this->permissions = ['clinic.records.read', 'clinic.records.write'];
        $this->routes['GET /clinic/patients/7/clinical-record'] = [200, $this->fichaApi()];
        $this->get('/clinica/pacientes/7/ficha?consulta=3')->assertOk()
            ->assertInertia(fn ($p) => $p->where('consultaResaltada', 3)->where('turnoSugerido', null));
        $this->get('/clinica/pacientes/7/ficha?consulta=abc')->assertOk()->assertInertia(fn ($p) => $p->where('consultaResaltada', null));
    }

    public function test_un_rol_sin_permiso_clinico_recibe_sin_permiso(): void
    {
        $this->permissions = ['clinic.patients.read', 'clinic.patients.create'];
        $this->routes['GET /clinic/patients/7/clinical-record'] = [403, ['code' => 'CLINIC_PERMISSION_DENIED']];
        $this->get('/clinica/pacientes/7/ficha')->assertForbidden()
            ->assertInertia(fn ($p) => $p->where('error', 'forbidden')->where('ficha', null));
    }

    public function test_modulo_sin_migrar(): void
    {
        $this->permissions = ['clinic.records.read'];
        $this->routes['GET /clinic/patients/7/clinical-record'] = [503, ['code' => 'CLINIC_MODULE_UNAVAILABLE']];
        $this->get('/clinica/pacientes/7/ficha')->assertStatus(503)->assertInertia(fn ($p) => $p->where('error', 'module_unavailable'));
    }

    public function test_antecedentes_validan_el_catalogo_y_limpian_textos(): void
    {
        $this->routes['PUT /clinic/patients/7/clinical-record/background'] = [200, []];
        $this->from('/clinica/pacientes/7/ficha')->post('/clinica/pacientes/7/ficha/antecedentes', ['condiciones' => ['inventada']])
            ->assertSessionHasErrors('condiciones.0');
        $this->post('/clinica/pacientes/7/ficha/antecedentes', ['condiciones' => ['diabetes', 'diabetes'], 'alergias' => '  ', 'medicacion' => ' Aspirina '])
            ->assertSessionHas('success', 'Antecedentes actualizados.');
        $body = $this->sentTo('PUT', '/clinic/patients/7/clinical-record/background')[0]['body'];
        $this->assertSame(['diabetes'], $body['condiciones']);
        $this->assertNull($body['alergias']);
        $this->assertSame('Aspirina', $body['medicacion']);
    }

    public function test_crear_consulta_desde_turno(): void
    {
        $this->routes['POST /clinic/patients/7/consultations'] = [201, ['id' => 9]];
        $this->post('/clinica/pacientes/7/consultas', ['motivo' => ' Dolor ', 'turno_id' => 50, 'evolucion' => ''])->assertSessionHas('success', 'Consulta registrada.');
        $body = $this->sentTo('POST', '/clinic/patients/7/consultations')[0]['body'];
        $this->assertSame(['motivo' => 'Dolor', 'turno_id' => 50], $body);
        $this->from('/clinica/pacientes/7/ficha')->post('/clinica/pacientes/7/consultas', ['motivo' => ''])->assertSessionHasErrors('motivo');
    }

    public function test_reglas_de_la_api_se_muestran(): void
    {
        $this->routes['POST /clinic/consultations/3/complete'] = [422, ['code' => 'CONSULTATION_EVOLUTION_REQUIRED', 'message' => 'Registrá la evolución antes de completar la consulta.']];
        $this->routes['PATCH /clinic/consultations/3'] = [409, ['code' => 'CONSULTATION_LOCKED', 'message' => 'La consulta ya fue completada o anulada y no se puede modificar.']];
        $this->from('/clinica/pacientes/7/ficha')->post('/clinica/consultas/3/completar')
            ->assertSessionHasErrors(['general' => 'Registrá la evolución antes de completar la consulta.']);
        $this->from('/clinica/pacientes/7/ficha')->patch('/clinica/consultas/3', ['motivo' => 'x'])
            ->assertSessionHasErrors(['general' => 'La consulta ya fue completada o anulada y no se puede modificar.']);
    }

    public function test_no_autor_recibe_sin_permiso(): void
    {
        $this->routes['POST /clinic/consultations/3/void'] = [403, ['code' => 'CONSULTATION_NOT_AUTHOR', 'message' => 'Solo el profesional responsable puede modificar esta consulta.']];
        $this->from('/clinica/pacientes/7/ficha')->post('/clinica/consultas/3/anular', ['motivo' => 'error'])
            ->assertSessionHasErrors(['general' => 'Solo el profesional responsable puede modificar esta consulta.']);
        // Un 403 de permiso genérico no expone detalles de la API.
        $this->routes['POST /clinic/consultations/4/void'] = [403, ['code' => 'CLINIC_PERMISSION_DENIED', 'message' => 'No tenés permiso para esta acción en la clínica.']];
        $this->from('/clinica/pacientes/7/ficha')->post('/clinica/consultas/4/anular', ['motivo' => 'error'])
            ->assertSessionHasErrors(['general' => 'Tu rol en esta clínica no permite esta acción.']);
        $this->from('/clinica/pacientes/7/ficha')->post('/clinica/consultas/3/anular', [])->assertSessionHasErrors('motivo');
    }
}
