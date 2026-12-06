<?php

namespace Tests\Feature\Plataforma;

use App\Http\Helpers\ApiSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * V1-8 — Plataforma → Clínicas. API simulada (Http::fake), SQLite en memoria y
 * sesión "array". La API es la autoridad; aquí se prueba la traducción de sus
 * respuestas y que la interfaz no confíe en datos del navegador.
 */
class ClinicaControllerTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://api-seguro.test';

    /** @var list<array{method: string, path: string, query: array, bearer: ?string, body: array}> */
    private array $sent = [];

    /** @var list<string> */
    private array $logs = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api_seguro.url' => self::API]);
        $this->withoutVite();
        Http::preventStrayRequests();
        Event::listen(MessageLogged::class, function (MessageLogged $e): void {
            $this->logs[] = $e->message.' '.json_encode($e->context);
        });
    }

    private function jwt(string $marker, int $ttl = 900): string
    {
        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        $exp = now()->getTimestamp() + $ttl;

        return $b64(['alg' => 'HS256']).'.'.$b64(['sub' => 1, 'authz_version' => 1, 'exp' => $exp, 'm' => $marker]).'.firma-'.$marker;
    }

    /** @param list<string>|null $platformRoles null = sesión sin la clave */
    private function loginAs(?array $platformRoles, ?array $rol = null, ?string $access = null): string
    {
        $access ??= $this->jwt('at1');
        $user = User::factory()->create(['email' => 'plataforma@example.test']);
        $fromApi = ['id' => 1, 'email' => 'plataforma@example.test', 'nombre' => 'Ana', 'apellido' => 'Prueba', 'rol' => $rol];
        if ($platformRoles !== null) {
            $fromApi['platform_roles'] = $platformRoles;
        }
        $this->actingAs($user)->withSession([
            ApiSession::ACCESS => $access,
            ApiSession::REFRESH => 'rt-1',
            ApiSession::EXPIRES => ApiSession::expirationOf($access),
            'user_from_api' => $fromApi,
            'menu_grupos' => [],
        ]);

        return $access;
    }

    /** @param array<string, callable> $routes "METHOD /path" => fn(Request) */
    private function fakeApi(array $routes): void
    {
        Http::fake(function (Request $request) use ($routes) {
            $path = '/'.ltrim((string) parse_url($request->url(), PHP_URL_PATH), '/');
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $auth = $request->header('Authorization')[0] ?? null;
            $this->sent[] = [
                'method' => $request->method(),
                'path' => $path,
                'query' => $query,
                'bearer' => $auth ? Str::after($auth, 'Bearer ') : null,
                'body' => $request->method() === 'GET' ? [] : ($request->data() ?? []),
            ];
            $key = $request->method().' '.$path;

            return isset($routes[$key]) ? $routes[$key]($request) : Http::response(['message' => 'no simulado '.$key], 599);
        });
    }

    private function clinic(int $id, string $name, ?string $code = null, string $status = 'active'): array
    {
        return [
            'id' => $id, 'name' => $name, 'code' => $code, 'status' => $status,
            'created_at' => '2026-12-06T15:00:00.000Z', 'updated_at' => '2026-12-06T15:00:00.000Z',
        ];
    }

    // ------------------------------------------------------------------ acceso

    public function test_admin_de_plataforma_ve_el_listado_paginado_con_filtros(): void
    {
        $access = $this->loginAs(['platform_admin']);
        $this->fakeApi([
            'GET /platform/clinics' => fn () => Http::response([
                'data' => [$this->clinic(1, 'Odonto Norte', 'norte') + ['secreto_interno' => 'x']],
                'total' => 11, 'page' => 2, 'limit' => 10, 'totalPages' => 2,
            ]),
        ]);

        $this->get('/plataforma/clinicas?page=2&search=+norte+&status=active')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Plataforma/Clinicas/Index')
                ->where('error', null)
                ->where('filters', ['page' => 2, 'search' => 'norte', 'status' => 'active'])
                ->where('meta', ['total' => 11, 'page' => 2, 'limit' => 10, 'totalPages' => 2])
                ->has('clinicas', 1)
                ->where('clinicas.0', $this->clinic(1, 'Odonto Norte', 'norte'))
                ->where('platform.isAdmin', true));

        $this->assertCount(1, $this->sent);
        $this->assertSame(['page' => '2', 'limit' => '10', 'search' => 'norte', 'status' => 'active'], $this->sent[0]['query']);
        $this->assertSame($access, $this->sent[0]['bearer']);
    }

    public function test_filtros_invalidos_se_descartan_antes_de_llamar_a_la_api(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi(['GET /platform/clinics' => fn () => Http::response(['data' => [], 'total' => 0, 'page' => 1, 'limit' => 10, 'totalPages' => 0])]);

        $this->get('/plataforma/clinicas?page=-3&status=deleted&search=')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters', ['page' => 1, 'search' => null, 'status' => null])
                ->has('clinicas', 0));

        $this->assertSame(['page' => '1', 'limit' => '10'], $this->sent[0]['query']);
    }

    public function test_usuario_sin_rol_de_plataforma_recibe_403_sin_llamar_a_la_api(): void
    {
        $this->fakeApi([]);
        $this->loginAs([], ['id' => 1, 'nombre' => 'Administrador']);

        $this->get('/plataforma/clinicas')->assertForbidden();
        $this->post('/plataforma/clinicas', ['name' => 'X'])->assertForbidden();
        $this->get('/plataforma/clinicas/1')->assertForbidden();
        $this->assertSame([], $this->sent);
    }

    public function test_sesion_sin_roles_de_plataforma_o_invitado_no_accede(): void
    {
        $this->fakeApi([]);
        $this->get('/plataforma/clinicas')->assertRedirect(route('login'));

        $this->loginAs(null);
        $this->get('/plataforma/clinicas')->assertForbidden();
        $this->assertSame([], $this->sent);
    }

    public function test_los_roles_enviados_por_el_navegador_se_ignoran(): void
    {
        $this->fakeApi([]);
        $this->loginAs([]);

        $this->get('/plataforma/clinicas?platform_roles[]=platform_admin', ['X-Platform-Roles' => 'platform_admin'])
            ->assertForbidden();
        $this->post('/plataforma/clinicas', ['name' => 'X', 'platform_roles' => ['platform_admin']])
            ->assertForbidden();
        $this->assertSame([], $this->sent);
    }

    public function test_rol_revocado_en_la_api_muestra_sin_permiso(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi(['GET /platform/clinics' => fn () => Http::response(['message' => 'Se requiere el rol de administrador de plataforma.'], 403)]);

        $this->get('/plataforma/clinicas')
            ->assertStatus(403)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Plataforma/Clinicas/Index')
                ->where('error', 'forbidden')
                ->has('clinicas', 0));
    }

    public function test_api_caida_muestra_servicio_no_disponible(): void
    {
        $this->loginAs(['platform_admin']);
        Http::fake(fn () => throw new ConnectionException('sin conexión'));

        $this->get('/plataforma/clinicas')
            ->assertStatus(503)
            ->assertInertia(fn (Assert $page) => $page->where('error', 'unavailable'));
    }

    // ------------------------------------------------------------------ alta

    public function test_crear_clinica_redirige_al_detalle_con_mensaje(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi(['POST /platform/clinics' => fn () => Http::response($this->clinic(7, 'Clínica Sonrisa', 'sonrisa'), 201)]);

        $this->from('/plataforma/clinicas')
            ->post('/plataforma/clinicas', ['name' => '  Clínica Sonrisa ', 'code' => 'Sonrisa', 'status' => 'active', 'clinic_id' => 99])
            ->assertRedirect('/plataforma/clinicas/7')
            ->assertSessionHas('success', 'Clínica creada correctamente.');

        $this->assertSame(['name' => 'Clínica Sonrisa', 'code' => 'Sonrisa', 'status' => 'active'], $this->sent[0]['body']);
    }

    public function test_codigo_opcional_no_se_envia_vacio(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi(['POST /platform/clinics' => fn () => Http::response($this->clinic(8, 'A'), 201)]);

        $this->post('/plataforma/clinicas', ['name' => 'A', 'code' => ''])->assertRedirect('/plataforma/clinicas/8');
        $this->assertSame(['name' => 'A'], $this->sent[0]['body']);
    }

    public function test_codigo_duplicado_muestra_el_error_en_el_campo_code(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi(['POST /platform/clinics' => fn () => Http::response(['message' => 'Ya existe una clínica con ese código.', 'statusCode' => 409], 409)]);

        $this->from('/plataforma/clinicas')
            ->post('/plataforma/clinicas', ['name' => 'B', 'code' => 'centro'])
            ->assertRedirect('/plataforma/clinicas')
            ->assertSessionHasErrors(['code' => 'Ya existe una clínica con ese código.']);
    }

    public function test_errores_de_validacion_de_la_api_se_asignan_a_su_campo(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi(['POST /platform/clinics' => fn () => Http::response([
            'message' => ['name must be shorter than or equal to 150 characters', 'code debe tener 2 a 64 caracteres', 'otro problema'],
            'statusCode' => 400,
        ], 400)]);

        $this->from('/plataforma/clinicas')
            ->post('/plataforma/clinicas', ['name' => 'Válido', 'code' => 'ok'])
            ->assertSessionHasErrors(['name', 'code', 'general']);
    }

    public function test_validacion_local_no_llama_a_la_api(): void
    {
        $this->fakeApi([]);
        $this->loginAs(['platform_admin']);

        $this->from('/plataforma/clinicas')
            ->post('/plataforma/clinicas', ['name' => '', 'code' => 'mi clinica', 'status' => 'disabled'])
            ->assertSessionHasErrors(['name', 'code', 'status']);
        $this->post('/plataforma/clinicas', ['name' => str_repeat('x', 151), 'code' => 'a'])
            ->assertSessionHasErrors(['name', 'code']);
        $this->assertSame([], $this->sent);
    }

    public function test_crear_con_rol_revocado_muestra_error_general(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi(['POST /platform/clinics' => fn () => Http::response(['message' => 'Prohibido'], 403)]);

        $this->from('/plataforma/clinicas')
            ->post('/plataforma/clinicas', ['name' => 'C'])
            ->assertSessionHasErrors('general');
    }

    // ------------------------------------------------------------------ detalle

    public function test_detalle_de_clinica(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi(['GET /platform/clinics/7' => fn () => Http::response($this->clinic(7, 'Clínica Sonrisa', 'sonrisa'))]);

        $this->get('/plataforma/clinicas/7')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Plataforma/Clinicas/Show')
                ->where('clinica', $this->clinic(7, 'Clínica Sonrisa', 'sonrisa'))
                ->where('error', null));
    }

    public function test_detalle_inexistente_404_y_id_no_numerico_sin_ruta(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi(['GET /platform/clinics/999' => fn () => Http::response(['message' => 'Clínica no encontrada.'], 404)]);

        $this->get('/plataforma/clinicas/999')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->where('clinica', null)->where('error', 'not_found'));
        $this->get('/plataforma/clinicas/abc')->assertNotFound();
        $this->assertCount(1, $this->sent);
    }

    // ------------------------------------------------------------------ SES-01

    public function test_401_en_el_listado_renueva_una_vez_y_reintenta_la_lectura(): void
    {
        $old = $this->loginAs(['platform_admin']);
        $new = $this->jwt('at2');
        $this->fakeApi([
            'GET /platform/clinics' => fn (Request $r) => str_contains($r->header('Authorization')[0] ?? '', $old)
                ? Http::response(['message' => 'Token inválido.'], 401)
                : Http::response(['data' => [], 'total' => 0, 'page' => 1, 'limit' => 10, 'totalPages' => 0]),
            'POST /auth/refresh' => fn () => Http::response(['access_token' => $new, 'refresh_token' => 'rt-2']),
        ]);

        $this->get('/plataforma/clinicas')->assertOk()->assertInertia(fn (Assert $p) => $p->where('error', null));

        $gets = array_values(array_filter($this->sent, fn ($c) => $c['path'] === '/platform/clinics'));
        $this->assertCount(2, $gets);
        $this->assertSame($new, $gets[1]['bearer']);
        $this->assertSame($new, session(ApiSession::ACCESS));
    }

    public function test_401_en_un_alta_no_repite_el_post(): void
    {
        $this->loginAs(['platform_admin']);
        $this->fakeApi([
            'POST /platform/clinics' => fn () => Http::response(['message' => 'Token inválido.'], 401),
            'POST /auth/refresh' => fn () => Http::response(['access_token' => $this->jwt('at2'), 'refresh_token' => 'rt-2']),
        ]);

        $this->from('/plataforma/clinicas')
            ->post('/plataforma/clinicas', ['name' => 'D'])
            ->assertSessionHasErrors('general');

        $posts = array_filter($this->sent, fn ($c) => $c['path'] === '/platform/clinics');
        $this->assertCount(1, $posts);
    }

    // ------------------------------------------------------------------ navegación

    public function test_la_navegacion_de_plataforma_solo_se_comparte_al_admin(): void
    {
        $this->fakeApi([]);
        $this->loginAs([], ['id' => 1, 'nombre' => 'Administrador']);
        $this->get('/dashboard')->assertOk()->assertInertia(fn (Assert $p) => $p->where('platform.isAdmin', false));
    }

    public function test_los_tokens_nunca_llegan_a_las_props(): void
    {
        $access = $this->loginAs(['platform_admin']);
        $this->fakeApi(['GET /platform/clinics' => fn () => Http::response(['data' => [], 'total' => 0, 'page' => 1, 'limit' => 10, 'totalPages' => 0])]);

        $html = $this->get('/plataforma/clinicas')->assertOk()->getContent();
        $this->assertStringNotContainsString($access, $html);
        $this->assertStringNotContainsString('rt-1', $html);
        foreach ($this->logs as $line) {
            $this->assertStringNotContainsString($access, $line);
        }
    }
}
