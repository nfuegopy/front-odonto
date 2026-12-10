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
 * V5 — Odontograma sobre la API simulada: permisos clínicos, hora de Paraguay, sin caché,
 * validación local (FDI, superficies, catálogo) y traducción de errores de la API.
 */
class OdontogramaTest extends TestCase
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

    private function odontogramaApi(): array
    {
        return [
            'denticion' => 'mixta',
            'catalogo' => [['code' => 'caries', 'name' => 'Caries', 'applies_to' => 'surface', 'category' => 'condition', 'color' => '#D32F2F', 'is_absence' => false]],
            'registros' => [[
                'id' => 5, 'pieza' => 36, 'superficie' => 'O', 'estado' => 'active', 'nota' => null, 'consulta_id' => 3,
                'finding' => ['code' => 'caries', 'name' => 'Caries', 'color' => '#D32F2F', 'category' => 'condition', 'is_absence' => false],
                'registrado_at' => '2026-12-09T13:30:00.000Z', 'profesional' => ['id' => 34, 'nombre' => 'Dana'], 'superseded_by_id' => null,
                'cerrado_at' => null, 'motivo_cierre' => null, 'es_autor' => true,
            ]],
            'profesional_propio' => ['id' => 34],
        ];
    }

    public function test_odontograma_en_hora_de_paraguay_sin_cache_y_con_consulta(): void
    {
        $this->permissions = ['clinic.records.read', 'clinic.records.write', 'clinic.patients.read'];
        $this->routes['GET /clinic/patients/7/odontogram'] = [200, $this->odontogramaApi()];
        $this->routes['GET /clinic/patients/7'] = [200, ['id' => 7, 'numero_ficha' => 2, 'status' => 'active', 'persona' => ['nombre' => 'Ana', 'apellido' => 'Prueba']]];
        $res = $this->get('/clinica/pacientes/7/odontograma?consulta=3')->assertOk()
            ->assertInertia(fn ($p) => $p->component('Clinica/Pacientes/Odontograma')
                ->where('odontograma.denticion', 'mixta')
                ->where('odontograma.registros.0.registrado.fecha', '2026-12-09')->where('odontograma.registros.0.registrado.hora', '10:30')
                ->where('paciente.nombre', 'Ana')->where('consultaId', 3)->where('puedeEscribir', true));
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        $this->assertSame('11', $this->sentTo('GET', '/clinic/patients/7/odontogram')[0]['clinic']);
    }

    public function test_sin_permiso_clinico_y_modulo_sin_migrar(): void
    {
        $this->permissions = ['clinic.patients.read'];
        $this->routes['GET /clinic/patients/7/odontogram'] = [403, ['code' => 'CLINIC_PERMISSION_DENIED']];
        $this->get('/clinica/pacientes/7/odontograma')->assertForbidden()->assertInertia(fn ($p) => $p->where('error', 'forbidden')->where('odontograma', null));
        $this->routes['GET /clinic/patients/7/odontogram'] = [503, ['code' => 'CLINIC_MODULE_UNAVAILABLE']];
        $this->get('/clinica/pacientes/7/odontograma')->assertStatus(503)->assertInertia(fn ($p) => $p->where('error', 'module_unavailable'));
        $this->routes['GET /clinic/patients/8/odontogram'] = [404, ['code' => 'PATIENT_NOT_FOUND']];
        $this->get('/clinica/pacientes/8/odontograma')->assertNotFound()->assertInertia(fn ($p) => $p->where('error', 'not_found'));
    }

    public function test_hallazgo_valida_fdi_superficie_y_codigo(): void
    {
        $this->routes['POST /clinic/patients/7/odontogram/findings'] = [201, []];
        $this->from('/clinica/pacientes/7/odontograma')->post('/clinica/pacientes/7/odontograma/hallazgos', ['pieza' => 99, 'superficie' => 'X', 'finding_code' => 'DROP TABLE'])
            ->assertSessionHasErrors(['pieza', 'superficie', 'finding_code']);
        $this->post('/clinica/pacientes/7/odontograma/hallazgos', ['pieza' => '36', 'superficie' => 'O', 'finding_code' => 'caries', 'nota' => '  ', 'consulta_id' => 3])
            ->assertSessionHas('success', 'Hallazgo registrado en el odontograma.');
        $this->assertSame(['pieza' => 36, 'superficie' => 'O', 'finding_code' => 'caries', 'consulta_id' => 3], $this->sentTo('POST', '/clinic/patients/7/odontogram/findings')[0]['body']);
        $this->assertEmpty($this->sentTo('POST', '/clinic/patients/7/odontogram/findings')[1] ?? []);
    }

    public function test_denticion_con_lista_cerrada(): void
    {
        $this->routes['PUT /clinic/patients/7/odontogram/dentition'] = [200, []];
        $this->from('/clinica/pacientes/7/odontograma')->put('/clinica/pacientes/7/odontograma/denticion', ['denticion' => 'adulta'])->assertSessionHasErrors('denticion');
        $this->put('/clinica/pacientes/7/odontograma/denticion', ['denticion' => 'temporal'])->assertSessionHas('success');
        $this->assertSame(['denticion' => 'temporal'], $this->sentTo('PUT', '/clinic/patients/7/odontogram/dentition')[0]['body']);
    }

    public function test_reglas_y_autoria_de_la_api_se_explican(): void
    {
        $this->routes['POST /clinic/patients/7/odontogram/findings'] = [422, ['code' => 'TOOTH_ABSENT', 'message' => 'La pieza figura como ausente.']];
        $this->from('/clinica/pacientes/7/odontograma')->post('/clinica/pacientes/7/odontograma/hallazgos', ['pieza' => 18, 'finding_code' => 'endodoncia'])
            ->assertSessionHasErrors(['general' => 'La pieza figura como ausente.']);
        $this->routes['POST /clinic/odontogram/findings/5/correct'] = [403, ['code' => 'FINDING_NOT_AUTHOR', 'message' => 'Solo el profesional que registró el hallazgo puede corregirlo.']];
        $this->from('/clinica/pacientes/7/odontograma')->post('/clinica/odontograma/registros/5/corregir', ['motivo' => 'error'])
            ->assertSessionHasErrors(['general' => 'Solo el profesional que registró el hallazgo puede corregirlo.']);
        $this->from('/clinica/pacientes/7/odontograma')->post('/clinica/odontograma/registros/5/corregir', [])->assertSessionHasErrors('motivo');
    }
}
