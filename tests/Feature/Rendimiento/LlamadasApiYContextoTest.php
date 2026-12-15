<?php

namespace Tests\Feature\Rendimiento;

use App\Http\Controllers\Clinica\PacientesController;
use App\Http\Helpers\ApiHelper;
use App\Http\Helpers\ApiSession;
use App\Http\Helpers\ClinicContext;
use App\Http\Middleware\EnsureClinicContext;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Rendimiento QA (etapa 0) — Arnés de regresión de llamadas Laravel → API.
 *
 * Fija cuántas llamadas hace cada pantalla, cuándo se revalida el contexto clínico,
 * qué pasa ante revocación, 401/403 y fallas de red (timeouts), y que las escrituras
 * nunca se repiten. Las etapas C1/C2 cambian SOLO las expectativas marcadas.
 */
class LlamadasApiYContextoTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://api-seguro.test';

    /**
     * Llamadas a /clinic/context que hace cada navegación con un contexto YA validado.
     * Etapa 0 (antes): 1. C2: 0 mientras la validación tenga menos de 60 s.
     */
    private const CONTEXTO_POR_NAVEGACION = 0;

    /** @var list<array{method: string, path: string, clinic: ?string, options: array}> */
    private array $sent = [];

    /** @var array<string, array{0: int, 1: mixed}> respuestas por "MÉTODO /ruta" */
    private array $routes = [];

    /** false = la API revocó la membresía: toda ruta clínica responde 403 CLINIC_ACCESS_DENIED. */
    private bool $acceso = true;

    /** Rutas ("MÉTODO /ruta") que simulan una falla de conexión (p. ej. timeout de cURL). */
    private array $sinConexion = [];

    private array $permisos = [
        'clinic.patients.read', 'clinic.patients.create', 'clinic.patients.update', 'clinic.patients.manage',
        'clinic.professionals.read', 'clinic.professionals.write', 'clinic.appointments.read', 'clinic.appointments.write',
        'clinic.members.read', 'clinic.records.read', 'clinic.catalog.read',
    ];

    private string $jwt;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api_seguro.url' => self::API]);
        $this->withoutVite();
        Http::preventStrayRequests();
        Http::fake(function (Request $r, array $options) {
            $path = (string) parse_url($r->url(), PHP_URL_PATH);
            $key = "{$r->method()} {$path}";
            $this->sent[] = ['method' => $r->method(), 'path' => $path, 'clinic' => $r->header('X-Clinic-Id')[0] ?? null, 'options' => $options];

            if (in_array($key, $this->sinConexion, true)) {
                return Http::failedConnection('cURL error 28: Operation timed out');
            }
            if (str_starts_with($path, '/clinic/') && ! $this->acceso) {
                return Http::response(['code' => 'CLINIC_ACCESS_DENIED', 'message' => 'No tenés acceso activo a esta clínica.'], 403);
            }
            if ($path === '/clinic/context' && ($r->header('X-Clinic-Id')[0] ?? null) !== '11') {
                return Http::response(['code' => 'CLINIC_ACCESS_DENIED'], 403); // solo hay membresía en la 11
            }
            if ($path === '/clinic/context') {
                return Http::response(['clinic_id' => 11, 'clinic_name' => 'Clinica Mia', 'membership_id' => 1, 'roles' => ['clinic_admin'], 'permissions' => $this->permisos]);
            }
            [$status, $body] = $this->routes[$key] ?? [599, ['message' => 'no simulado']];

            return Http::response($body, $status);
        });

        $this->routes = [
            'GET /clinic/patients' => [200, ['data' => [['id' => 7, 'numero_ficha' => 1, 'persona' => ['nombre' => 'Ana', 'apellido' => 'Prueba']]], 'total' => 1, 'page' => 1, 'limit' => 20, 'totalPages' => 1]],
            'GET /clinic/personas/candidates' => [200, []],
            'GET /clinic/procedures' => [200, ['procedimientos' => [], 'hallazgos' => []]],
            'GET /clinic/members' => [200, []],
            'GET /clinic/professionals' => [200, ['data' => [['id' => 3, 'persona' => ['nombre' => 'Dana', 'apellido' => 'D'], 'especialidad' => 'general']]]],
            'GET /clinic/employees' => [200, ['data' => [], 'total' => 0, 'page' => 1, 'limit' => 20]],
            'GET /clinic/appointments/scope' => [200, ['alcance' => 'clinica', 'profesional' => null, 'puede_excepciones' => true]],
            'GET /clinic/agenda-settings' => [200, ['default_duration_min' => 30, 'slot_step_min' => 15, 'configured' => true]],
            'GET /clinic/appointments' => [200, [[
                'id' => 1, 'starts_at' => '2026-12-11T12:00:00.000Z', 'ends_at' => '2026-12-11T12:30:00.000Z', 'duracion_min' => 30,
                'status' => 'scheduled', 'motivo' => null, 'cancel_reason' => null,
                'paciente' => ['id' => 7, 'numero_ficha' => 1, 'nombre' => 'Ana Prueba'], 'profesional' => ['id' => 3, 'nombre' => 'Dana D', 'especialidad' => 'general'],
            ]]],
            'GET /clinic/consultations/by-appointments' => [200, []],
            'POST /clinic/patients' => [201, ['id' => 9, 'numero_ficha' => 3]],
        ];

        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        $this->jwt = $b64(['alg' => 'HS256']).'.'.$b64(['sub' => 4, 'authz_version' => 1, 'exp' => time() + 900]).'.firma';
        $this->actingAs(User::factory()->create())->withSession([
            ApiSession::ACCESS => $this->jwt,
            ApiSession::REFRESH => 'rt',
            ApiSession::EXPIRES => time() + 900,
            'user_from_api' => ['id' => 4, 'email' => 'd@example.test', 'nombre' => 'Dana', 'apellido' => 'D', 'rol' => null, 'platform_roles' => [],
                'memberships' => [['clinic_id' => 11, 'clinic_name' => 'Clinica Mia', 'roles' => [['code' => 'clinic_admin', 'name' => 'Admin']]]]],
            ClinicContext::KEY => ['clinic_id' => 11, 'clinic_name' => 'Clinica Mia', 'membership_id' => 1, 'roles' => ['clinic_admin'], 'permissions' => $this->permisos],
        ]);
    }

    /** @return list<string> "MÉTODO /ruta" de las llamadas registradas desde $desde. */
    private function llamadas(int $desde = 0): array
    {
        return array_map(fn ($c) => "{$c['method']} {$c['path']}", array_slice($this->sent, $desde));
    }

    /** Navega una vez (contexto validado) y devuelve las llamadas de la navegación siguiente. */
    private function llamadasDeLaSegundaVisita(string $url, array $headers = []): array
    {
        $this->get('/dashboard')->assertOk(); // primera navegación: valida el contexto
        $desde = count($this->sent);
        $this->get($url, $headers)->assertOk();

        return $this->llamadas($desde);
    }

    private function contexto(): array
    {
        return array_fill(0, self::CONTEXTO_POR_NAVEGACION, 'GET /clinic/context');
    }

    // --- Cantidad de llamadas por pantalla ---------------------------------------------

    public function test_dashboard(): void
    {
        $this->assertSame($this->contexto(), $this->llamadasDeLaSegundaVisita('/dashboard'));
    }

    public function test_pacientes(): void
    {
        $this->assertSame([...$this->contexto(), 'GET /clinic/patients'], $this->llamadasDeLaSegundaVisita('/clinica/pacientes'));
    }

    public function test_busqueda_de_candidatos_del_persona_picker(): void
    {
        $this->assertSame(
            [...$this->contexto(), 'GET /clinic/personas/candidates'],
            $this->llamadasDeLaSegundaVisita('/clinica/pacientes/candidatos?q=ana', ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']),
        );
    }

    public function test_procedimientos(): void
    {
        $this->assertSame([...$this->contexto(), 'GET /clinic/procedures'], $this->llamadasDeLaSegundaVisita('/clinica/procedimientos'));
    }

    public function test_miembros(): void
    {
        $this->assertSame([...$this->contexto(), 'GET /clinic/members'], $this->llamadasDeLaSegundaVisita('/clinica/miembros'));
    }

    public function test_profesionales(): void
    {
        $this->assertSame(
            [...$this->contexto(), 'GET /clinic/professionals', 'GET /clinic/members'],
            $this->llamadasDeLaSegundaVisita('/clinica/profesionales'),
        );
    }

    public function test_empleados(): void
    {
        $this->assertSame(
            [...$this->contexto(), 'GET /clinic/employees', 'GET /clinic/members'],
            $this->llamadasDeLaSegundaVisita('/clinica/empleados'),
        );
    }

    public function test_agenda(): void
    {
        $this->assertSame([
            ...$this->contexto(),
            'GET /clinic/appointments/scope', 'GET /clinic/agenda-settings', 'GET /clinic/professionals',
            'GET /clinic/appointments', 'GET /clinic/consultations/by-appointments',
        ], $this->llamadasDeLaSegundaVisita('/clinica/agenda?fecha=2026-12-11'));
    }

    // --- Aislamiento entre clínicas ---------------------------------------------------

    public function test_todas_las_llamadas_llevan_la_clinica_del_contexto(): void
    {
        foreach (['/dashboard', '/clinica/pacientes', '/clinica/agenda?fecha=2026-12-11', '/clinica/profesionales'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->assertNotEmpty($this->sent);
        foreach ($this->sent as $c) {
            $this->assertSame('11', $c['clinic'], "{$c['method']} {$c['path']} sin X-Clinic-Id de la clínica elegida");
        }
    }

    // --- Revocación de membresía --------------------------------------------------------

    public function test_revocacion_bloquea_los_datos_desde_la_solicitud_siguiente(): void
    {
        $this->get('/clinica/pacientes')->assertOk()->assertInertia(fn ($p) => $p->has('pacientes', 1));

        $this->acceso = false; // la API revocó la membresía

        $res = $this->get('/clinica/pacientes');
        $res->assertRedirect(route('clinica.seleccionar', absolute: false));
        $this->assertStringNotContainsString('Prueba', (string) $res->getContent());
        $this->assertNull(session(ClinicContext::KEY));
        $this->get('/clinica/seleccionar')->assertOk()
            ->assertInertia(fn ($p) => $p->where('aviso', EnsureClinicContext::REVOKED_MESSAGE));
    }

    public function test_revocacion_bloquea_la_busqueda_json(): void
    {
        $this->get('/clinica/pacientes')->assertOk();
        $this->acceso = false;

        $res = $this->get('/clinica/pacientes/candidatos?q=ana', ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']);
        $this->assertTrue($res->isRedirect(route('clinica.seleccionar')), 'la búsqueda debe cortar y mandar al selector');
        $this->assertNull(session(ClinicContext::KEY));
    }

    public function test_revocacion_en_una_escritura_no_registra_nada_y_va_al_selector(): void
    {
        $this->get('/clinica/pacientes')->assertOk();
        $this->acceso = false;

        $this->from('/clinica/pacientes')->post('/clinica/pacientes', ['persona' => ['nombre' => 'Ana', 'apellido' => 'Gómez']])
            ->assertRedirect(route('clinica.seleccionar', absolute: false))
            ->assertStatus(303);
        $this->assertNull(session(ClinicContext::KEY));
        $this->assertFalse(session()->has('success'));
        $this->assertLessThanOrEqual(1, count(array_filter($this->llamadas(), fn ($c) => $c === 'POST /clinic/patients')));
    }

    // --- 403 sin permiso (no es revocación) -----------------------------------------------

    public function test_403_por_permiso_no_borra_la_clinica(): void
    {
        $this->routes['GET /clinic/patients'] = [403, ['code' => 'CLINIC_PERMISSION_DENIED', 'message' => 'x']];

        $this->get('/clinica/pacientes')->assertForbidden()->assertInertia(fn ($p) => $p->where('error', 'forbidden'));
        $this->assertSame(11, session(ClinicContext::KEY.'.clinic_id'));
    }

    // --- Fallas de red / timeouts --------------------------------------------------------

    public function test_timeout_en_una_lectura_muestra_servicio_no_disponible_y_conserva_la_sesion(): void
    {
        $this->sinConexion = ['GET /clinic/patients'];

        $res = $this->get('/clinica/pacientes');
        $res->assertStatus(503)->assertInertia(fn ($p) => $p->where('error', 'unavailable'));
        $this->assertStringNotContainsString('cURL', (string) $res->getContent());
        $this->assertAuthenticated('web');
        $this->assertSame($this->jwt, session(ApiSession::ACCESS));
        $this->assertSame(11, session(ClinicContext::KEY.'.clinic_id'));
        $this->assertCount(1, array_filter($this->llamadas(), fn ($c) => $c === 'GET /clinic/patients'));
    }

    public function test_timeout_en_una_escritura_no_se_reintenta_ni_expone_detalles(): void
    {
        $this->sinConexion = ['POST /clinic/patients'];

        $res = $this->from('/clinica/pacientes')->post('/clinica/pacientes', ['persona' => ['nombre' => 'Ana', 'apellido' => 'Gómez']]);
        $res->assertRedirect('/clinica/pacientes')->assertSessionHasErrors('general');
        $this->assertStringNotContainsString('cURL', (string) session('errors')->first('general'));
        // C1: mensaje controlado que no invita a reenviar a ciegas (evita duplicados).
        $this->assertSame(PacientesController::ESCRITURA_SIN_CONFIRMAR, session('errors')->first('general'));
        $this->assertFalse(session()->has('success'));
        $this->assertCount(1, array_filter($this->llamadas(), fn ($c) => $c === 'POST /clinic/patients'), 'una escritura jamás se repite');
        $this->assertAuthenticated('web');
    }

    public function test_401_en_una_escritura_renueva_pero_no_repite_la_operacion(): void
    {
        $this->routes['POST /auth/refresh'] = [200, ['access_token' => $this->jwt.'x', 'refresh_token' => 'rt2']];
        $this->routes['POST /clinic/patients'] = [401, ['message' => 'Token inválido.']];

        $this->from('/clinica/pacientes')->post('/clinica/pacientes', ['persona' => ['nombre' => 'Ana', 'apellido' => 'Gómez']]);
        $this->assertCount(1, array_filter($this->llamadas(), fn ($c) => $c === 'POST /clinic/patients'));
        $this->assertCount(1, array_filter($this->llamadas(), fn ($c) => $c === 'POST /auth/refresh'));
        $this->assertSame('rt2', session(ApiSession::REFRESH));
    }

    // --- C1: límites de espera -------------------------------------------------------------

    public function test_c1_lecturas_esperan_como_maximo_10s_y_conectan_en_5s(): void
    {
        $this->get('/clinica/agenda?fecha=2026-12-11')->assertOk();
        $gets = array_filter($this->sent, fn ($c) => $c['method'] === 'GET');
        $this->assertNotEmpty($gets);
        foreach ($gets as $c) {
            $this->assertSame(ApiHelper::READ_TIMEOUT_SECONDS, $c['options']['timeout'] ?? null, "timeout de {$c['path']}");
            $this->assertSame(ApiHelper::CONNECT_TIMEOUT_SECONDS, $c['options']['connect_timeout'] ?? null, "connect_timeout de {$c['path']}");
        }
        $this->assertSame(10, ApiHelper::READ_TIMEOUT_SECONDS);
        $this->assertSame(5, ApiHelper::CONNECT_TIMEOUT_SECONDS);
    }

    public function test_c1_escrituras_esperan_como_maximo_20s(): void
    {
        $this->from('/clinica/pacientes')->post('/clinica/pacientes', ['persona' => ['nombre' => 'Ana', 'apellido' => 'Gómez']])
            ->assertSessionHas('success');
        $post = array_values(array_filter($this->sent, fn ($c) => $c['method'] === 'POST'))[0];
        $this->assertSame(ApiHelper::WRITE_TIMEOUT_SECONDS, $post['options']['timeout'] ?? null);
        $this->assertSame(ApiHelper::CONNECT_TIMEOUT_SECONDS, $post['options']['connect_timeout'] ?? null);
        $this->assertSame(20, ApiHelper::WRITE_TIMEOUT_SECONDS);
    }

    public function test_c1_401_en_lectura_reintenta_una_vez_con_el_mismo_limite_de_lectura(): void
    {
        $nuevo = $this->jwt.'n';
        $this->routes['POST /auth/refresh'] = [200, ['access_token' => $nuevo, 'refresh_token' => 'rt2']];
        $this->routes['GET /clinic/patients'] = [401, ['message' => 'Token inválido.']];
        $this->get('/clinica/pacientes');
        $gets = array_values(array_filter($this->sent, fn ($c) => $c['method'] === 'GET' && $c['path'] === '/clinic/patients'));
        $this->assertCount(2, $gets, 'un intento + un único reintento');
        foreach ($gets as $c) {
            $this->assertSame(ApiHelper::READ_TIMEOUT_SECONDS, $c['options']['timeout'] ?? null);
        }
    }

    // --- C2: ventana de revalidación del contexto clínico ---------------------------------

    private function contextCalls(int $desde = 0): int
    {
        return count(array_filter($this->llamadas($desde), fn ($c) => $c === 'GET /clinic/context'));
    }

    public function test_c2_sesion_sin_marca_de_validacion_revalida_una_vez(): void
    {
        $this->get('/clinica/pacientes')->assertOk();
        $this->get('/clinica/pacientes')->assertOk();
        $this->assertSame(1, $this->contextCalls(), 'el contexto sembrado sin marca se revalida en la 1.ª navegación y no en la 2.ª');
        $this->assertIsInt(session(ClinicContext::KEY.'.'.ClinicContext::VALIDATED_AT));
    }

    public function test_c2_revalida_al_superar_60_segundos(): void
    {
        $this->get('/dashboard')->assertOk();
        $desde = count($this->sent);

        $this->travel(59)->seconds();
        $this->get('/clinica/pacientes')->assertOk();
        $this->assertSame(0, $this->contextCalls($desde), 'a los 59 s no se revalida');

        $this->travel(2)->seconds(); // 61 s desde la validación
        $this->get('/clinica/pacientes')->assertOk();
        $this->assertSame(1, $this->contextCalls($desde), 'a los 61 s se revalida');

        $this->get('/clinica/pacientes')->assertOk();
        $this->assertSame(1, $this->contextCalls($desde), 'la revalidación reinicia la ventana');
    }

    public function test_c2_una_marca_futura_no_se_considera_valida(): void
    {
        $this->get('/dashboard')->assertOk();
        session()->put(ClinicContext::KEY.'.'.ClinicContext::VALIDATED_AT, now()->getTimestamp() + 3600);
        $desde = count($this->sent);
        $this->get('/clinica/pacientes')->assertOk();
        $this->assertSame(1, $this->contextCalls($desde));
    }

    public function test_c2_403_por_permiso_fuerza_revalidar_en_la_solicitud_siguiente(): void
    {
        $this->get('/dashboard')->assertOk();
        $this->routes['GET /clinic/patients'] = [403, ['code' => 'CLINIC_PERMISSION_DENIED', 'message' => 'x']];
        $this->get('/clinica/pacientes')->assertForbidden();
        $this->assertSame(11, session(ClinicContext::KEY.'.clinic_id'), 'sin permiso no es revocación');

        $desde = count($this->sent);
        $this->get('/dashboard')->assertOk();
        $this->assertSame(1, $this->contextCalls($desde), 'tras un 403 de permiso los permisos se vuelven a leer de la API');
    }

    public function test_c2_revocacion_dentro_de_la_ventana_se_detecta_en_la_primera_llamada_de_datos(): void
    {
        $this->get('/dashboard')->assertOk(); // contexto fresco: la ventana NO protege los datos
        $this->acceso = false;
        $desde = count($this->sent);

        $this->get('/clinica/pacientes')->assertRedirect(route('clinica.seleccionar', absolute: false));
        $this->assertSame(['GET /clinic/patients'], $this->llamadas($desde), 'la API negó la lectura: ningún dato llegó a la pantalla');
        $this->assertNull(session(ClinicContext::KEY));
    }

    public function test_c2_dashboard_dentro_de_la_ventana_no_tiene_datos_y_se_limpia_al_vencer(): void
    {
        $this->get('/dashboard')->assertOk();
        $this->acceso = false;

        // Dentro de la ventana el dashboard (sin datos clínicos) puede seguir mostrando la clínica.
        $this->get('/dashboard')->assertOk();
        $this->travel(61)->seconds();
        $this->get('/dashboard')->assertOk()
            ->assertInertia(fn ($p) => $p->where('clinic.current', null)
                ->where('flash.clinicNotice', EnsureClinicContext::REVOKED_MESSAGE));
        $this->assertNull(session(ClinicContext::KEY));
    }

    public function test_c2_la_marca_de_validacion_no_llega_al_navegador(): void
    {
        $html = $this->get('/dashboard')->assertOk()->getContent();
        $this->assertStringNotContainsString(ClinicContext::VALIDATED_AT, $html);
        $version = app(\App\Http\Middleware\HandleInertiaRequests::class)->version(request());
        $json = $this->get('/dashboard', [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) $version,
        ])->assertOk()->getContent();
        $this->assertStringNotContainsString(ClinicContext::VALIDATED_AT, $json);
    }

    public function test_c2_403_de_otra_clinica_no_borra_la_clinica_elegida(): void
    {
        $this->get('/dashboard')->assertOk();
        // Elegir otra clínica sin acceso: la API responde 403 CLINIC_ACCESS_DENIED para la 12.
        $desde = count($this->sent);
        $this->from('/clinica/seleccionar')->post('/clinica/seleccionar', ['clinic_id' => 12])->assertSessionHasErrors('clinic_id');
        $this->assertSame([['GET /clinic/context', '12']], array_map(fn ($c) => ["{$c['method']} {$c['path']}", $c['clinic']], array_slice($this->sent, $desde)));
        $this->assertSame(11, session(ClinicContext::KEY.'.clinic_id'), 'la 11 sigue elegida');
    }
}
