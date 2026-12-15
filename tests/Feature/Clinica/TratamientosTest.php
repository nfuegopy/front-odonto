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
 * V6 — Diagnósticos, planes y procedimientos sobre la API simulada: hora de Paraguay, sin
 * caché, validación local de importes en guaraníes y traducción de reglas de la API.
 */
class TratamientosTest extends TestCase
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

    private function tratamientosApi(): array
    {
        return [
            'diagnosticos' => [['id' => 2, 'descripcion' => 'Caries', 'pieza' => 36, 'superficie' => 'O', 'status' => 'active', 'status_reason' => null,
                'odontograma_registro_id' => 5, 'consulta_id' => null, 'created_at' => '2026-12-09T13:00:00.000Z', 'profesional' => ['id' => 34, 'nombre' => 'Dana'], 'es_autor' => true]],
            'planes' => [[
                'id' => 4, 'titulo' => 'Plan', 'observaciones' => null, 'status' => 'accepted', 'version' => 2, 'moneda' => 'PYG',
                'subtotal' => 860000, 'descuento' => 60000, 'descuento_motivo' => 'Frecuente', 'total' => 800000,
                'decision_at' => '2026-12-09T14:00:00.000Z', 'decision_nota' => null, 'created_at' => '2026-12-09T13:00:00.000Z',
                'profesional' => ['id' => 34, 'nombre' => 'Dana'], 'es_responsable' => true, 'progreso' => ['realizados' => 1, 'total' => 3],
                'items' => [['id' => 9, 'procedimiento' => ['code' => 'resina', 'name' => 'Resina'], 'diagnostico_id' => 2, 'etapa' => 1, 'orden' => 1,
                    'pieza' => 36, 'superficie' => 'O', 'precio_unitario' => 250000, 'cantidad' => 1, 'subtotal' => 250000, 'status' => 'done',
                    'fecha_prevista' => null, 'turno_id' => null, 'consulta_id' => 3, 'realizado_at' => '2026-12-09T15:45:00.000Z', 'realizado_por' => 'Dana',
                    'odontograma_registro_id' => 6, 'notas' => null, 'cancel_reason' => null]],
                'versiones' => [['version' => 2, 'evento' => 'accepted', 'motivo' => null, 'total' => 800000, 'created_at' => '2026-12-09T14:00:00.000Z']],
            ]],
            'profesional_propio' => ['id' => 34],
        ];
    }

    public function test_tratamientos_en_hora_de_paraguay_sin_cache_con_catalogo_y_turnos(): void
    {
        $this->permissions = ['clinic.records.read', 'clinic.records.write', 'clinic.patients.read', 'clinic.appointments.read'];
        $this->routes['GET /clinic/patients/7/treatments'] = [200, $this->tratamientosApi()];
        $this->routes['GET /clinic/treatments/catalog'] = [200, [['code' => 'resina', 'name' => 'Resina', 'requires' => 'surface', 'default_price' => 250000]]];
        $this->routes['GET /clinic/patients/7'] = [200, ['id' => 7, 'numero_ficha' => 2, 'status' => 'active', 'persona' => ['nombre' => 'Ana', 'apellido' => 'Prueba']]];
        $this->routes['GET /clinic/appointments'] = [200, [
            ['id' => 50, 'starts_at' => '2026-12-12T14:00:00.000Z', 'status' => 'confirmed'],
            ['id' => 51, 'starts_at' => '2026-12-13T14:00:00.000Z', 'status' => 'cancelled'],
        ]];
        $res = $this->get('/clinica/pacientes/7/tratamientos?consulta=3')->assertOk()
            ->assertInertia(fn ($p) => $p->component('Clinica/Pacientes/Tratamientos')
                ->where('tratamientos.planes.0.items.0.realizado.hora', '12:45')
                ->where('tratamientos.planes.0.decision.fecha', '2026-12-09')
                ->where('tratamientos.diagnosticos.0.creado.hora', '10:00')
                ->where('catalogo.0.code', 'resina')->where('consultaId', 3)
                ->has('turnos', 1)->where('turnos.0.etiqueta', '12/12/2026 11:00'));
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        $this->assertSame('7', (string) $this->sentTo('GET', '/clinic/appointments')[0]['query']['paciente_id']);
    }

    public function test_impresion_usa_el_plan_del_paciente_y_precio_guardado(): void
    {
        $this->permissions = ['clinic.records.read', 'clinic.patients.read'];
        $this->routes['GET /clinic/patients/7/treatments'] = [200, $this->tratamientosApi()];
        $this->routes['GET /clinic/patients/7'] = [200, ['persona' => ['nombre' => 'Ana', 'apellido' => 'Prueba']]];
        $this->get('/clinica/pacientes/7/planes/4/imprimir')->assertOk()
            ->assertSee('Ana Prueba')->assertSee('Resina')->assertSee('250.000')->assertSee('800.000');
        $this->get('/clinica/pacientes/7/planes/5/imprimir')->assertNotFound();
        $this->routes['GET /clinic/patients/7/treatments'] = [403, ['code' => 'CLINIC_PERMISSION_DENIED']];
        $this->get('/clinica/pacientes/7/planes/4/imprimir')->assertForbidden();
    }

    public function test_sin_permiso_clinico(): void
    {
        $this->permissions = ['clinic.patients.read'];
        $this->routes['GET /clinic/patients/7/treatments'] = [403, ['code' => 'CLINIC_PERMISSION_DENIED']];
        $this->get('/clinica/pacientes/7/tratamientos')->assertForbidden()->assertInertia(fn ($p) => $p->where('error', 'forbidden')->where('tratamientos', null));
    }

    public function test_procedimiento_propio_y_cambio_de_precio(): void
    {
        $this->routes['POST /clinic/treatment-plans/4/items'] = [201, ['ok' => true]];
        $this->routes['POST /clinic/plan-items/9/price'] = [200, ['ok' => true]];
        $this->post('/clinica/planes/4/items', ['procedure_code' => 'local:41', 'clinic_id' => 12])->assertSessionHas('success');
        $this->assertSame(['procedure_code' => 'local:41'], $this->sentTo('POST', '/clinic/treatment-plans/4/items')[0]['body']);
        $this->post('/clinica/plan-items/9/precio', ['precio_unitario' => '42000', 'subtotal' => 1])->assertSessionHas('success');
        $this->assertSame(['precio_unitario' => 42000], $this->sentTo('POST', '/clinic/plan-items/9/price')[0]['body']);
        $this->post('/clinica/plan-items/9/precio', ['precio_unitario' => -1])->assertSessionHasErrors('precio_unitario');
    }

    public function test_procedimiento_valida_guaranies_enteros_y_ubicacion(): void
    {
        $this->routes['POST /clinic/treatment-plans/4/items'] = [201, ['ok' => true]];
        $this->from('/clinica/pacientes/7/tratamientos')->post('/clinica/planes/4/items', ['procedure_code' => 'resina', 'precio_unitario' => 1.5, 'cantidad' => 0, 'pieza' => 99, 'fecha_prevista' => '20/12/2026'])
            ->assertSessionHasErrors(['precio_unitario', 'cantidad', 'pieza', 'fecha_prevista']);
        $this->post('/clinica/planes/4/items', ['procedure_code' => 'resina', 'pieza' => 36, 'superficie' => 'O', 'precio_unitario' => '250000', 'cantidad' => '2', 'notas' => ' ', 'motivo' => 'Ajuste'])
            ->assertSessionHas('success', 'Procedimiento agregado al plan.');
        $this->assertSame(['procedure_code' => 'resina', 'pieza' => 36, 'superficie' => 'O', 'precio_unitario' => 250000, 'cantidad' => 2, 'motivo' => 'Ajuste'],
            $this->sentTo('POST', '/clinic/treatment-plans/4/items')[0]['body']);
    }

    public function test_descuento_y_cambios_del_plan(): void
    {
        $this->routes['PATCH /clinic/treatment-plans/4'] = [200, ['ok' => true]];
        $this->from('/clinica/pacientes/7/tratamientos')->patch('/clinica/planes/4', ['descuento' => -1])->assertSessionHasErrors('descuento');
        $this->patch('/clinica/planes/4', ['descuento' => 60000, 'descuento_motivo' => ' Frecuente ', 'motivo' => 'Acordado'])->assertSessionHas('success', 'Plan actualizado.');
        $this->assertSame(['descuento' => 60000, 'descuento_motivo' => 'Frecuente', 'motivo' => 'Acordado'], $this->sentTo('PATCH', '/clinic/treatment-plans/4')[0]['body']);
        $this->routes['PATCH /clinic/treatment-plans/5'] = [422, ['code' => 'PLAN_CHANGE_REASON_REQUIRED', 'message' => 'Un plan aceptado solo se modifica indicando el motivo.']];
        $this->from('/clinica/pacientes/7/tratamientos')->patch('/clinica/planes/5', ['titulo' => 'Otro'])
            ->assertSessionHasErrors(['general' => 'Un plan aceptado solo se modifica indicando el motivo.']);
    }

    public function test_decision_seguimiento_y_motivos(): void
    {
        $this->routes['POST /clinic/treatment-plans/4/decision'] = [200, ['ok' => true]];
        $this->routes['POST /clinic/plan-items/9/status'] = [200, ['ok' => true]];
        $this->routes['POST /clinic/plan-items/9/complete'] = [200, ['ok' => true]];
        $this->from('/clinica/pacientes/7/tratamientos')->post('/clinica/planes/4/decision', ['decision' => 'maybe'])->assertSessionHasErrors('decision');
        $this->post('/clinica/planes/4/decision', ['decision' => 'accepted', 'nota' => ''])->assertSessionHas('success', 'Plan aceptado por el paciente.');
        $this->assertSame(['decision' => 'accepted'], $this->sentTo('POST', '/clinic/treatment-plans/4/decision')[0]['body']);
        $this->from('/clinica/pacientes/7/tratamientos')->post('/clinica/plan-items/9/estado', ['status' => 'done'])->assertSessionHasErrors('status');
        $this->post('/clinica/plan-items/9/estado', ['status' => 'scheduled', 'turno_id' => 50])->assertSessionHas('success', 'Procedimiento programado.');
        $this->post('/clinica/plan-items/9/completar', ['consulta_id' => 3])->assertSessionHas('success', 'Procedimiento realizado. El odontograma se actualizó.');
        $this->assertSame(['consulta_id' => 3], $this->sentTo('POST', '/clinic/plan-items/9/complete')[0]['body']);
        $this->from('/clinica/pacientes/7/tratamientos')->post('/clinica/plan-items/9/cancelar', [])->assertSessionHasErrors('motivo');
        $this->from('/clinica/pacientes/7/tratamientos')->post('/clinica/planes/4/cancelar', [])->assertSessionHasErrors('motivo');
        $this->from('/clinica/pacientes/7/tratamientos')->post('/clinica/diagnosticos/2/estado', ['status' => 'voided'])->assertSessionHasErrors('motivo');
    }

    public function test_responsable_y_diagnostico(): void
    {
        $this->routes['POST /clinic/treatment-plans/4/propose'] = [403, ['code' => 'PLAN_NOT_RESPONSIBLE', 'message' => 'Solo el profesional responsable del plan puede modificarlo.']];
        $this->from('/clinica/pacientes/7/tratamientos')->post('/clinica/planes/4/proponer')
            ->assertSessionHasErrors(['general' => 'Solo el profesional responsable del plan puede modificarlo.']);
        $this->routes['POST /clinic/patients/7/diagnoses'] = [201, ['id' => 3]];
        $this->post('/clinica/pacientes/7/diagnosticos', ['descripcion' => ' Gingivitis ', 'odontograma_registro_id' => 5])->assertSessionHas('success', 'Diagnóstico registrado.');
        $this->assertSame(['descripcion' => 'Gingivitis', 'odontograma_registro_id' => 5], $this->sentTo('POST', '/clinic/patients/7/diagnoses')[0]['body']);
    }
}
