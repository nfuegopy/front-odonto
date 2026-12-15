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
 * Periodontograma sobre la API simulada: permisos propios, hora de Paraguay, valores no
 * registrados, comparación, impresión y traducción de errores.
 */
class PeriodontogramaTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://api-seguro.test';

    /** @var list<array{method: string, path: string, clinic: ?string, query: array, body: array}> */
    private array $sent = [];

    /** @var array<string, array{0: int, 1: mixed}> respuestas por "MÉTODO /ruta" */
    private array $routes = [];

    private array $permissions = ['clinic.patients.read', 'clinic.periodontogram.read', 'clinic.periodontogram.write'];

    /** Datos extra del contexto (menú dinámico). */
    private array $contexto = [];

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
                return Http::response(['clinic_id' => 11, 'clinic_name' => 'Clinica Mia', 'membership_id' => 1, 'roles' => ['clinic_admin'], 'permissions' => $this->permissions] + $this->contexto);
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

    private function evaluacion(int $id = 5, array $extra = []): array
    {
        return $extra + [
            'id' => $id, 'paciente_id' => 7, 'consulta_id' => null, 'evaluado_at' => '2026-12-09T13:30:00.000Z', 'estado' => 'draft',
            'observaciones' => 'Control', 'version' => 2, 'finalizado_at' => null, 'anulado_at' => null, 'motivo_anulacion' => null,
            'profesional' => ['id' => 34, 'nombre' => 'Dana Prueba'], 'es_autor' => true,
            'resumen' => ['sitios_sondados' => 2, 'sondaje_max' => 5, 'sangrado' => ['con' => 1, 'registrados' => 2], 'placa' => ['con' => 0, 'registrados' => 0], 'supuracion' => ['con' => 0, 'registrados' => 0]],
            'piezas' => [
                ['pieza' => 16, 'estado' => 'presente', 'movilidad' => 0, 'furca_v' => 2, 'furca_l' => null, 'furca_m' => null, 'furca_d' => null, 'nota' => 'Nota <b>16</b>', 'sitios' => [
                    ['sitio' => 'MV', 'sondaje' => 5, 'recesion' => 2, 'nic' => 7, 'sangrado' => true, 'placa' => null, 'supuracion' => null],
                    ['sitio' => 'V', 'sondaje' => 0, 'recesion' => null, 'nic' => null, 'sangrado' => false, 'placa' => null, 'supuracion' => null],
                ]],
                ['pieza' => 18, 'estado' => 'ausente', 'movilidad' => null, 'furca_v' => null, 'furca_l' => null, 'furca_m' => null, 'furca_d' => null, 'nota' => null, 'sitios' => []],
            ],
        ];
    }

    private function conPaciente(): void
    {
        $this->routes['GET /clinic/patients/7'] = [200, ['id' => 7, 'numero_ficha' => 2, 'status' => 'active', 'persona' => ['nombre' => 'Ana', 'apellido' => 'Prueba', 'documento_numero' => null]]];
    }

    public function test_historial_en_hora_de_paraguay_y_sin_cache(): void
    {
        $this->conPaciente();
        $this->routes['GET /clinic/patients/7/periodontograms'] = [200, ['evaluaciones' => [$this->evaluacion()], 'profesional_propio' => ['id' => 34]]];
        $res = $this->get('/clinica/periodontograma/pacientes/7?consulta=3')->assertOk()
            ->assertInertia(fn ($p) => $p->component('Clinica/Periodontograma/Historial')
                ->where('evaluaciones.0.evaluado.fecha', '2026-12-09')->where('evaluaciones.0.evaluado.hora', '10:30')
                ->where('esProfesional', true)->where('puedeEscribir', true)->where('consultaId', 3)->where('paciente.nombre', 'Ana'));
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        $this->assertSame('11', $this->sentTo('GET', '/clinic/patients/7/periodontograms')[0]['clinic']);
    }

    public function test_errores_de_lectura(): void
    {
        foreach ([[403, 'CLINIC_PERMISSION_DENIED', 'forbidden'], [404, 'PERIO_NOT_FOUND', 'not_found'], [503, 'CLINIC_MODULE_UNAVAILABLE', 'module_unavailable']] as [$status, $code, $error]) {
            $this->routes['GET /clinic/periodontograms/5'] = [$status, ['code' => $code]];
            $this->get('/clinica/periodontograma/evaluaciones/5')->assertStatus($status)->assertInertia(fn ($p) => $p->where('error', $error)->where('evaluacion', null));
            $this->get('/clinica/periodontograma/evaluaciones/5/imprimir')->assertStatus($status);
        }
    }

    public function test_crear_envia_fecha_con_zona_y_abre_el_borrador(): void
    {
        $this->routes['POST /clinic/patients/7/periodontograms'] = [201, $this->evaluacion(9)];
        $this->post('/clinica/periodontograma/pacientes/7', ['fecha' => '2026-12-09', 'hora' => '10:30', 'consulta_id' => 3])
            ->assertRedirect('/clinica/periodontograma/evaluaciones/9');
        $this->assertSame(['evaluado_at' => '2026-12-09T10:30:00-03:00', 'consulta_id' => 3], $this->sentTo('POST', '/clinic/patients/7/periodontograms')[0]['body']);

        $this->routes['POST /clinic/patients/7/periodontograms'] = [409, ['code' => 'PERIO_DRAFT_EXISTS', 'message' => 'Ya tenés una evaluación en borrador']];
        $this->from('/clinica/periodontograma/pacientes/7')->post('/clinica/periodontograma/pacientes/7', ['fecha' => '2026-12-09', 'hora' => '10:30'])
            ->assertSessionHasErrors(['general' => 'Ya tenés una evaluación en borrador']);
    }

    public function test_guardar_distingue_cero_no_y_no_registrado(): void
    {
        $this->routes['PUT /clinic/periodontograms/5'] = [200, $this->evaluacion()];
        $this->from('/clinica/periodontograma/evaluaciones/5')->put('/clinica/periodontograma/evaluaciones/5', [
            'version' => 2, 'fecha' => '2026-12-09', 'hora' => '10:30', 'observaciones' => '  ',
            'piezas' => [['pieza' => 16, 'estado' => 'presente', 'movilidad' => 0, 'furca_v' => '', 'nota' => '',
                'sitios' => [['sitio' => 'MV', 'sondaje' => '0', 'recesion' => '', 'sangrado' => false, 'placa' => null, 'supuracion' => true]]]],
        ])->assertRedirect('/clinica/periodontograma/evaluaciones/5')->assertSessionHasNoErrors();
        $this->assertSame([
            'version' => 2, 'evaluado_at' => '2026-12-09T10:30:00-03:00', 'observaciones' => null,
            'piezas' => [['pieza' => 16, 'estado' => 'presente', 'movilidad' => 0, 'furca_v' => null, 'furca_l' => null, 'furca_m' => null, 'furca_d' => null, 'nota' => null,
                'sitios' => [['sitio' => 'MV', 'sondaje' => 0, 'recesion' => null, 'sangrado' => false, 'placa' => null, 'supuracion' => true]]]],
        ], $this->sentTo('PUT', '/clinic/periodontograms/5')[0]['body']);
    }

    public function test_guardar_invalido_no_llega_a_la_api_ni_deja_mediciones_en_la_sesion(): void
    {
        $pieza = fn (array $sitio) => ['version' => 2, 'fecha' => '2026-12-09', 'hora' => '10:30', 'piezas' => [['pieza' => 16, 'estado' => 'presente', 'sitios' => [$sitio + ['sitio' => 'MV']]]]];
        $this->put('/clinica/periodontograma/evaluaciones/5', $pieza(['sondaje' => 25]))
            ->assertSessionHasErrors(['piezas.0.sitios.0.sondaje' => 'La profundidad de sondaje debe ser un número entero de 0 a 20 mm.']);
        $this->assertArrayNotHasKey('piezas', session()->getOldInput());
        $this->put('/clinica/periodontograma/evaluaciones/5', $pieza(['sitio' => 'X', 'sondaje' => 2]))->assertSessionHasErrors('piezas.0.sitios.0.sitio');
        $this->assertSame([], $this->sentTo('PUT', '/clinic/periodontograms/5'));
    }

    public function test_autoria_y_conflicto_de_version_se_explican(): void
    {
        $datos = ['version' => 2, 'fecha' => '2026-12-09', 'hora' => '10:30', 'piezas' => []];
        foreach ([[403, 'PERIO_NOT_AUTHOR', 'Solo el profesional responsable'], [409, 'PERIO_VERSION_CONFLICT', 'Se modificó en otra pantalla'], [422, 'PERIO_RULE', 'La pieza 18 figura ausente']] as [$status, $code, $msg]) {
            $this->routes['PUT /clinic/periodontograms/5'] = [$status, ['code' => $code, 'message' => $msg]];
            $this->put('/clinica/periodontograma/evaluaciones/5', $datos)->assertSessionHasErrors(['general' => $msg]);
        }
    }

    public function test_finalizar_y_anular(): void
    {
        $this->routes['POST /clinic/periodontograms/5/finalize'] = [200, $this->evaluacion()];
        $this->routes['POST /clinic/periodontograms/5/void'] = [200, $this->evaluacion()];
        $this->post('/clinica/periodontograma/evaluaciones/5/finalizar', ['version' => 2])->assertSessionHasNoErrors();
        $this->assertSame(['version' => 2], $this->sentTo('POST', '/clinic/periodontograms/5/finalize')[0]['body']);
        $this->post('/clinica/periodontograma/evaluaciones/5/anular', ['motivo' => ' '])->assertSessionHasErrors('motivo');
        $this->post('/clinica/periodontograma/evaluaciones/5/anular', ['motivo' => ' Error '])->assertSessionHasNoErrors();
        $this->assertSame(['motivo' => 'Error'], $this->sentTo('POST', '/clinic/periodontograms/5/void')[0]['body']);
    }

    public function test_comparar_ordena_por_fecha_y_exige_el_mismo_paciente(): void
    {
        $this->conPaciente();
        $this->routes['GET /clinic/periodontograms/5'] = [200, $this->evaluacion(5)];
        $this->routes['GET /clinic/periodontograms/6'] = [200, $this->evaluacion(6, ['evaluado_at' => '2026-06-01T13:30:00.000Z'])];
        $this->routes['GET /clinic/periodontograms/8'] = [200, $this->evaluacion(8, ['paciente_id' => 99])];
        $this->get('/clinica/periodontograma/pacientes/7/comparar?a=5&b=6')->assertOk()->assertInertia(fn ($p) => $p->where('anterior.id', 6)->where('posterior.id', 5));
        $this->get('/clinica/periodontograma/pacientes/7/comparar?a=5&b=8')->assertNotFound()->assertInertia(fn ($p) => $p->where('anterior', null)->where('error', 'not_found'));
        $this->get('/clinica/periodontograma/pacientes/7/comparar?a=5&b=5')->assertRedirect();
    }

    public function test_impresion_solo_muestra_lo_medido(): void
    {
        $this->conPaciente();
        $this->routes['GET /clinic/periodontograms/5'] = [200, $this->evaluacion()];
        $res = $this->get('/clinica/periodontograma/evaluaciones/5/imprimir')->assertOk()
            ->assertSee('Clinica Mia')->assertSee('Ana Prueba')->assertSee('09/12/2026 10:30')->assertSee('Dana Prueba')
            ->assertSee('BORRADOR')->assertSee('1 de 2 sitios registrados')->assertSee('Firma y sello')->assertSee('Nota <b>16</b>');
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        // El gráfico recibe lo mismo que la API, sin las notas (texto libre) y sin valores agregados.
        $res->assertSee('id="arcada-0"', false)->assertSee('id="arcada-1"', false)->assertSee('Sin datos registrados');
        preg_match('#id="datos-periodontograma">(.*?)</script>#s', $res->getContent(), $j);
        $grafico = json_decode($j[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertEquals(array_map(fn ($p) => array_diff_key($p, ['nota' => 1]), $this->evaluacion()['piezas']), $grafico);
        preg_match_all('#<td[^>]*>([^<]+)</td>#', $res->getContent(), $m);
        $this->assertEqualsCanonicalizing(['0', '5', '2', '7', '−', '+', '0', 'V2'], array_map('trim', array_filter($m[1], fn ($x) => trim($x) !== '')));
    }

    public function test_menus_independientes_segun_permiso_y_area(): void
    {
        $this->routes['GET /clinic/patients'] = [200, ['data' => [['id' => 7, 'numero_ficha' => 2, 'status' => 'active', 'persona' => ['nombre' => 'Ana', 'apellido' => 'Prueba']]], 'total' => 1, 'page' => 1, 'limit' => 20, 'totalPages' => 1]];
        $this->get('/clinica/periodontograma')->assertOk()->assertInertia(fn ($p) => $p->component('Clinica/Odontologia/Pacientes')->where('modulo', 'periodontograma')->where('pacientes.0.apellido', 'Prueba'));
        $this->get('/clinica/odontograma')->assertForbidden();

        // Área Odontología deshabilitada en la clínica: ni con el permiso.
        $this->contexto = ['navigation' => [], 'dentistry' => false];
        session()->put(ClinicContext::KEY, ['navigation' => [], 'dentistry' => false] + session(ClinicContext::KEY));
        $this->get('/clinica/periodontograma')->assertForbidden()->assertInertia(fn ($p) => $p->where('pacientes', []));
    }
}
