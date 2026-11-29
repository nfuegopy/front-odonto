<?php

namespace Tests\Feature\Auth;

use App\Http\Helpers\ApiSession;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Continuidad de sesión Laravel/NestJS (JWT de 15 min + refresh token rotativo).
 * Entorno aislado: SQLite en memoria, sesión y cache "array", API simulada con Http::fake.
 */
class ApiSessionContinuityTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://api-seguro.test';

    /** @var list<array{method: string, path: string, bearer: ?string, refresh: ?string}> */
    private array $sent = [];

    /** @var list<array{message: string, context: array}> */
    private array $logs = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.api_seguro.url' => self::API]);
        $this->withoutVite();
        Http::preventStrayRequests();
        $this->travelTo(now()->startOfSecond());

        Event::listen(MessageLogged::class, function (MessageLogged $event): void {
            $this->logs[] = ['message' => $event->message, 'context' => $event->context];
        });
    }

    // ------------------------------------------------------------------ helpers

    private function jwt(int $exp, string $marker): string
    {
        $b64 = fn (array $data) => rtrim(strtr(base64_encode(json_encode($data)), '+/', '-_'), '=');

        return $b64(['alg' => 'HS256', 'typ' => 'JWT'])
            .'.'.$b64(['sub' => 1, 'authz_version' => 1, 'iat' => $exp - 900, 'exp' => $exp, 'm' => $marker])
            .'.firma-simulada-'.$marker;
    }

    private function loginAs(string $access, ?string $refresh): User
    {
        $user = User::factory()->create(['email' => 'admin@odontologia.test']);

        $session = [
            ApiSession::ACCESS => $access,
            'user_from_api' => [
                'id' => 1, 'email' => 'admin@odontologia.test', 'nombre' => 'Admin',
                'apellido' => 'Principal', 'rol' => ['id' => 1, 'nombre' => 'Administrador'],
            ],
            'menu_grupos' => [],
        ];
        if ($refresh !== null) {
            $session[ApiSession::REFRESH] = $refresh;
        }
        $exp = ApiSession::expirationOf($access);
        if ($exp !== null) {
            $session[ApiSession::EXPIRES] = $exp;
        }

        $this->actingAs($user)->withSession($session);

        return $user;
    }

    /**
     * API simulada. $routes: "METHOD /path" => callable(Request): response.
     * Registra cada llamada (método, ruta, bearer y refresh_token enviado).
     */
    private function fakeApi(array $routes): void
    {
        Http::fake(function (Request $request) use ($routes) {
            $path = '/'.ltrim((string) parse_url($request->url(), PHP_URL_PATH), '/');
            $auth = $request->header('Authorization')[0] ?? null;
            $this->sent[] = [
                'method' => $request->method(),
                'path' => $path,
                'bearer' => $auth !== null ? Str::after($auth, 'Bearer ') : null,
                'refresh' => $request['refresh_token'] ?? null,
            ];
            $key = $request->method().' '.$path;
            if (! isset($routes[$key])) {
                return Http::response(['message' => 'no simulado: '.$key], 599);
            }

            return $routes[$key]($request);
        });
    }

    private function calls(string $method, string $path): array
    {
        return array_values(array_filter($this->sent, fn ($c) => $c['method'] === $method && $c['path'] === $path));
    }

    private function refreshReturns(array &$issued, int $ttl = 900): callable
    {
        return function () use (&$issued, $ttl) {
            $n = count($issued) + 2;
            $pair = ['access_token' => $this->jwt(now()->getTimestamp() + $ttl, "at{$n}"), 'refresh_token' => "rt-{$n}-".Str::random(8)];
            $issued[] = $pair;

            return Http::response($pair, 200);
        };
    }

    private function assertExpiredRedirect($response): void
    {
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status', ApiSession::EXPIRED_MESSAGE);
        $this->assertGuest('web');
        foreach (ApiSession::keys() as $key) {
            $this->assertFalse(session()->has($key), "la sesión conserva {$key}");
        }
    }

    // ------------------------------------------------------------------ tests

    public function test_login_guarda_access_refresh_y_vencimiento_solo_en_la_sesion_del_servidor(): void
    {
        $access = $this->jwt(now()->getTimestamp() + 900, 'login');
        $this->fakeApi([
            'POST /auth/login' => fn () => Http::response([
                'access_token' => $access,
                'refresh_token' => 'rt-login-secreto-1',
                'user' => ['id' => 1, 'nombre' => 'Admin', 'apellido' => 'P', 'email' => 'admin@odontologia.test',
                    'rol' => ['id' => 1, 'nombre' => 'Administrador']],
            ], 200),
            'GET /roles/1/menus' => fn () => Http::response([], 200),
        ]);

        $this->post('/login', ['email' => 'admin@odontologia.test', 'password' => 'ClaveSegura123!'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertSame($access, session(ApiSession::ACCESS));
        $this->assertSame('rt-login-secreto-1', session(ApiSession::REFRESH));
        $this->assertSame(now()->getTimestamp() + 900, session(ApiSession::EXPIRES));

        $page = $this->get('/dashboard');
        $page->assertOk();
        $this->assertStringNotContainsString($access, $page->getContent());
        $this->assertStringNotContainsString('rt-login-secreto-1', $page->getContent());
        $this->assertStringNotContainsString('api_token', $page->getContent());
    }

    public function test_respuesta_de_login_con_refresh_token_invalido_se_rechaza(): void
    {
        $this->fakeApi([
            'POST /auth/login' => fn () => Http::response([
                'access_token' => $this->jwt(now()->getTimestamp() + 900, 'x'),
                'refresh_token' => '',
                'user' => ['id' => 1, 'nombre' => 'A', 'apellido' => 'B', 'email' => 'admin@odontologia.test',
                    'rol' => ['id' => 1, 'nombre' => 'Administrador']],
            ], 200),
        ]);

        $this->post('/login', ['email' => 'admin@odontologia.test', 'password' => 'ClaveSegura123!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest('web');
        $this->assertFalse(session()->has(ApiSession::ACCESS));
    }

    public function test_solicitud_antes_del_vencimiento_usa_el_token_vigente_sin_renovar(): void
    {
        $access = $this->jwt(now()->getTimestamp() + 600, 'vigente');
        $this->loginAs($access, 'rt-1');
        $this->fakeApi(['GET /roles' => fn () => Http::response([['id' => 1, 'nombre' => 'Administrador']], 200)]);

        $this->get('/admin/roles')->assertOk();

        $this->assertCount(1, $this->calls('GET', '/roles'));
        $this->assertSame($access, $this->calls('GET', '/roles')[0]['bearer']);
        $this->assertCount(0, $this->calls('POST', '/auth/refresh'));
    }

    public function test_renueva_despues_de_15_minutos_y_usa_el_nuevo_token(): void
    {
        $this->loginAs($this->jwt(now()->getTimestamp() + 900, 'at1'), 'rt-1');
        $issued = [];
        $this->fakeApi([
            'POST /auth/refresh' => $this->refreshReturns($issued),
            'GET /roles' => fn () => Http::response([], 200),
        ]);

        $this->travel(16)->minutes();
        $this->get('/admin/roles')->assertOk();

        $this->assertCount(1, $this->calls('POST', '/auth/refresh'));
        $this->assertSame('rt-1', $this->calls('POST', '/auth/refresh')[0]['refresh']);
        $this->assertSame($issued[0]['access_token'], $this->calls('GET', '/roles')[0]['bearer']);
        $this->assertSame($issued[0]['access_token'], session(ApiSession::ACCESS));
        $this->assertSame($issued[0]['refresh_token'], session(ApiSession::REFRESH));
        $this->assertSame(now()->getTimestamp() + 900, session(ApiSession::EXPIRES));
        $this->assertAuthenticated('web');
    }

    public function test_la_renovacion_proactiva_ocurre_antes_de_cargar_el_menu(): void
    {
        // Hallazgo de la prueba E2E: el menú se resuelve en HandleInertiaRequests; la renovación
        // debe ocurrir antes de cualquier llamada a la API, incluida la del menú.
        $this->loginAs($this->jwt(now()->getTimestamp() + 900, 'at1'), 'rt-1');
        session()->forget('menu_grupos');
        $issued = [];
        $this->fakeApi([
            'POST /auth/refresh' => $this->refreshReturns($issued),
            'GET /roles/1/menus' => fn () => Http::response([], 200),
            'GET /roles' => fn () => Http::response([], 200),
        ]);

        $this->travel(16)->minutes();
        $this->get('/admin/roles')->assertOk();

        $this->assertSame('POST /auth/refresh', $this->sent[0]['method'].' '.$this->sent[0]['path']);
        $this->assertSame($issued[0]['access_token'], $this->calls('GET', '/roles/1/menus')[0]['bearer']);
    }

    public function test_sesion_vencida_en_un_patch_redirige_con_303(): void
    {
        $this->loginAs($this->jwt(now()->getTimestamp() + 900, 'at1'), 'rt-vencido');
        $this->fakeApi([
            'POST /auth/refresh' => fn () => Http::response(['message' => 'Refresh token inválido o expirado.'], 401),
        ]);

        $this->travel(16)->minutes();
        $response = $this->patch(route('admin.roles.update', 1), ['nombre' => 'X'], ['X-Inertia' => 'true']);

        $response->assertStatus(303);
        $response->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_refresh_token_rotado_nunca_se_reutiliza(): void
    {
        $this->loginAs($this->jwt(now()->getTimestamp() + 900, 'at1'), 'rt-1');
        $issued = [];
        $this->fakeApi([
            'POST /auth/refresh' => $this->refreshReturns($issued),
            'GET /roles' => fn () => Http::response([], 200),
        ]);

        $this->travel(16)->minutes();
        $this->get('/admin/roles')->assertOk();
        $this->travel(16)->minutes();
        $this->get('/admin/roles')->assertOk();

        $refreshes = $this->calls('POST', '/auth/refresh');
        $this->assertCount(2, $refreshes);
        $this->assertSame('rt-1', $refreshes[0]['refresh']);
        $this->assertSame($issued[0]['refresh_token'], $refreshes[1]['refresh']);
        $this->assertSame($issued[1]['refresh_token'], session(ApiSession::REFRESH));
    }

    public function test_401_inesperado_renueva_y_reintenta_una_sola_vez_la_lectura(): void
    {
        $this->loginAs('token-opaco-sin-exp', 'rt-1');
        $issued = [];
        $this->fakeApi([
            'POST /auth/refresh' => $this->refreshReturns($issued),
            'GET /roles' => fn (Request $r) => str_contains($r->header('Authorization')[0], 'token-opaco')
                ? Http::response(['message' => 'Unauthorized', 'statusCode' => 401], 401)
                : Http::response([['id' => 1, 'nombre' => 'Administrador']], 200),
        ]);

        $this->get('/admin/roles')->assertOk();

        $this->assertCount(2, $this->calls('GET', '/roles'));
        $this->assertSame($issued[0]['access_token'], $this->calls('GET', '/roles')[1]['bearer']);
        $this->assertCount(1, $this->calls('POST', '/auth/refresh'));
        $this->assertAuthenticated('web');
    }

    public function test_refresh_token_vencido_cierra_la_sesion_y_redirige_al_login(): void
    {
        $this->loginAs($this->jwt(now()->getTimestamp() + 900, 'at1'), 'rt-vencido');
        $this->fakeApi([
            'POST /auth/refresh' => fn () => Http::response(['message' => 'Refresh token inválido o expirado.', 'statusCode' => 401], 401),
            'GET /roles' => fn () => Http::response([], 200),
        ]);

        $this->travel(16)->minutes();
        $this->assertExpiredRedirect($this->get('/admin/roles'));

        $this->assertCount(1, $this->calls('POST', '/auth/refresh'));
        $this->assertCount(0, $this->calls('GET', '/roles'), 'el controlador no debe ejecutarse');
    }

    public function test_refresh_token_revocado_tras_401_cierra_la_sesion_sin_bucles(): void
    {
        $this->loginAs($this->jwt(now()->getTimestamp() + 600, 'at1'), 'rt-revocado');
        $this->fakeApi([
            'POST /auth/refresh' => fn () => Http::response(['message' => 'Refresh token inválido o expirado.', 'statusCode' => 401], 401),
            'GET /roles' => fn () => Http::response(['message' => 'Token inválido.', 'statusCode' => 401], 401),
        ]);

        $this->assertExpiredRedirect($this->get('/admin/roles'));

        $this->assertCount(1, $this->calls('GET', '/roles'));
        $this->assertCount(1, $this->calls('POST', '/auth/refresh'));
    }

    public function test_401_sin_refresh_token_cierra_la_sesion_en_una_escritura(): void
    {
        // Reemplaza el caso 401 retirado de UsuarioControllerTest: sin refresh token no hay renovación posible.
        $this->loginAs('jwt-admin-session-token-123', null);
        $this->fakeApi([
            'POST /usuarios' => fn () => Http::response(['message' => 'Unauthorized', 'statusCode' => 401], 401),
        ]);

        $response = $this->from(route('admin.usuario.index'))->post(route('admin.usuario.store'), [
            'email' => 'seguro@odontologia.test', 'password' => 'ClaveSegura2026!', 'persona_id' => 3,
        ]);

        $this->assertExpiredRedirect($response);
        $this->assertCount(1, $this->calls('POST', '/usuarios'));
        $this->assertCount(0, $this->calls('POST', '/auth/refresh'));
    }

    public function test_escritura_con_401_no_se_repite_pero_la_sesion_queda_renovada(): void
    {
        $this->loginAs('token-opaco-sin-exp', 'rt-1');
        $issued = [];
        $this->fakeApi([
            'POST /auth/refresh' => $this->refreshReturns($issued),
            'POST /roles' => fn () => Http::response(['message' => 'Unauthorized', 'statusCode' => 401], 401),
        ]);

        $response = $this->from(route('admin.roles.index'))->post(route('admin.roles.store'), ['nombre' => 'Nuevo']);

        $response->assertRedirect(route('admin.roles.index'));
        $response->assertSessionHasErrors(['api_error' => 'No se pudo crear el rol.']);
        $this->assertCount(1, $this->calls('POST', '/roles'), 'la escritura no se reintenta');
        $this->assertCount(1, $this->calls('POST', '/auth/refresh'));
        $this->assertSame($issued[0]['access_token'], session(ApiSession::ACCESS));
        $this->assertAuthenticated('web');
    }

    public function test_logout_revoca_el_refresh_token_en_la_api(): void
    {
        $access = $this->jwt(now()->getTimestamp() + 600, 'at1');
        $this->loginAs($access, 'rt-a-revocar');
        $this->fakeApi(['POST /auth/logout' => fn () => Http::response(['message' => 'ok'], 200)]);

        $this->post('/logout')->assertRedirect('/');

        $logout = $this->calls('POST', '/auth/logout');
        $this->assertCount(1, $logout);
        $this->assertSame($access, $logout[0]['bearer']);
        $this->assertSame('rt-a-revocar', $logout[0]['refresh']);
        $this->assertGuest('web');
        foreach (ApiSession::keys() as $key) {
            $this->assertFalse(session()->has($key));
        }
    }

    public function test_logout_con_access_vencido_renueva_y_revoca_el_par_nuevo(): void
    {
        $this->loginAs($this->jwt(now()->getTimestamp() + 900, 'at1'), 'rt-1');
        $issued = [];
        $this->fakeApi([
            'POST /auth/refresh' => $this->refreshReturns($issued),
            'POST /auth/logout' => fn () => Http::response(['message' => 'ok'], 200),
        ]);

        $this->travel(16)->minutes();
        $this->post('/logout')->assertRedirect('/');

        $logout = $this->calls('POST', '/auth/logout');
        $this->assertCount(1, $logout);
        $this->assertSame($issued[0]['access_token'], $logout[0]['bearer']);
        $this->assertSame($issued[0]['refresh_token'], $logout[0]['refresh']);
        $this->assertGuest('web');
    }

    public function test_logout_local_se_completa_aunque_la_api_falle(): void
    {
        $this->loginAs($this->jwt(now()->getTimestamp() + 600, 'at1'), 'rt-1');
        $this->fakeApi(['POST /auth/logout' => fn () => throw new ConnectionException('API caída')]);

        $this->post('/logout')->assertRedirect('/');

        $this->assertGuest('web');
        $this->assertFalse(session()->has(ApiSession::REFRESH));
    }

    public function test_varias_llamadas_de_una_misma_solicitud_comparten_una_sola_renovacion(): void
    {
        $this->loginAs('token-opaco-sin-exp', 'rt-1');
        $issued = [];
        $unauthorizedUnlessNew = fn (Request $r) => str_contains($r->header('Authorization')[0], 'token-opaco')
            ? Http::response(['message' => 'Unauthorized', 'statusCode' => 401], 401)
            : Http::response([], 200);
        $this->fakeApi([
            'POST /auth/refresh' => $this->refreshReturns($issued),
            'GET /menu-rol' => $unauthorizedUnlessNew,
            'GET /menu' => $unauthorizedUnlessNew,
            'GET /roles' => $unauthorizedUnlessNew,
        ]);

        $this->get('/admin/menuroles')->assertOk();

        $this->assertCount(1, $this->calls('POST', '/auth/refresh'), 'una sola rotación por solicitud');
        $this->assertSame($issued[0]['access_token'], $this->calls('GET', '/menu')[0]['bearer']);
        $this->assertSame($issued[0]['access_token'], $this->calls('GET', '/roles')[0]['bearer']);
    }

    public function test_solicitudes_simultaneas_de_la_misma_sesion_se_serializan(): void
    {
        $this->assertTrue(config('session.block'));
        $this->assertGreaterThanOrEqual(30, config('session.block_lock_seconds'));
        $this->assertTrue(app('session')->shouldBlock());

        // Otra solicitud de la misma sesión tiene el lock: esta no debe ejecutar el controlador.
        // El reloj debe avanzar para que expire la espera del lock (setUp lo congela).
        $this->travelBack();
        $sessionId = Str::random(40);
        config(['session.block_wait_seconds' => 1]);
        $this->loginAs($this->jwt(now()->getTimestamp() + 600, 'at1'), 'rt-1');
        $this->fakeApi(['GET /roles' => fn () => Http::response([], 200)]);
        $lock = Cache::lock('session:'.$sessionId, 10);
        $this->assertTrue($lock->get());

        $this->withoutExceptionHandling();
        try {
            $this->withCookie(config('session.cookie'), $sessionId)->get('/admin/roles');
            $this->fail('Se esperaba que la solicitud esperara el lock de la sesión.');
        } catch (LockTimeoutException) {
            $this->assertCount(0, $this->calls('GET', '/roles'), 'no corre en paralelo con la solicitud que tiene el lock');
        } finally {
            $lock->release();
        }
    }

    public function test_cuenta_suspendida_no_renueva_y_cierra_la_sesion(): void
    {
        $this->loginAs($this->jwt(now()->getTimestamp() + 600, 'at1'), 'rt-1');
        $this->fakeApi([
            // JwtStrategy rechaza la cuenta no activa; refresh también (isAccountEnabled).
            'GET /roles' => fn () => Http::response(['message' => 'Token inválido.', 'statusCode' => 401], 401),
            'POST /auth/refresh' => fn () => Http::response(['message' => 'Refresh token inválido o expirado.', 'statusCode' => 401], 401),
        ]);

        $this->assertExpiredRedirect($this->get('/admin/roles'));
        $this->assertCount(1, $this->calls('GET', '/roles'), 'sin reintento tras la renovación fallida');
    }

    public function test_403_no_dispara_renovacion_ni_cierra_la_sesion(): void
    {
        $access = $this->jwt(now()->getTimestamp() + 600, 'at1');
        $this->loginAs($access, 'rt-1');
        $this->fakeApi(['GET /roles' => fn () => Http::response(['message' => 'Sin permiso', 'statusCode' => 403], 403)]);

        $this->get('/admin/roles')->assertOk();

        $this->assertCount(0, $this->calls('POST', '/auth/refresh'));
        $this->assertAuthenticated('web');
        $this->assertSame($access, session(ApiSession::ACCESS));
        $this->assertSame('rt-1', session(ApiSession::REFRESH));
    }

    public function test_cambio_de_contrasena_revoca_las_sesiones_y_el_panel_cierra_la_sesion(): void
    {
        // Tras cambiar la contraseña la API incrementa authz_version (JWT viejo -> 401)
        // y revoca todos los refresh tokens (refresh -> 401).
        $this->loginAs($this->jwt(now()->getTimestamp() + 600, 'authz-v1'), 'rt-anterior-al-cambio');
        $this->fakeApi([
            'GET /roles' => fn () => Http::response(['message' => 'Token inválido.', 'statusCode' => 401], 401),
            'POST /auth/refresh' => fn () => Http::response(['message' => 'Refresh token inválido o expirado.', 'statusCode' => 401], 401),
        ]);

        $this->assertExpiredRedirect($this->get('/admin/roles'));
    }

    public function test_api_inaccesible_durante_la_renovacion_no_invalida_la_sesion(): void
    {
        $access = $this->jwt(now()->getTimestamp() + 900, 'at1');
        $this->loginAs($access, 'rt-1');
        $this->fakeApi([
            'POST /auth/refresh' => fn () => throw new ConnectionException('API caída'),
            'GET /roles' => fn () => throw new ConnectionException('API caída'),
        ]);

        $this->travel(16)->minutes();
        $this->get('/admin/roles')->assertOk();

        $this->assertAuthenticated('web');
        $this->assertSame($access, session(ApiSession::ACCESS));
        $this->assertSame('rt-1', session(ApiSession::REFRESH));
    }

    public function test_api_con_error_5xx_en_la_renovacion_no_invalida_la_sesion(): void
    {
        $this->loginAs($this->jwt(now()->getTimestamp() + 900, 'at1'), 'rt-1');
        $this->fakeApi([
            'POST /auth/refresh' => fn () => Http::response(['message' => 'interno'], 503),
            'GET /roles' => fn () => Http::response(['message' => 'interno'], 503),
        ]);

        $this->travel(16)->minutes();
        $this->get('/admin/roles')->assertOk();

        $this->assertAuthenticated('web');
        $this->assertSame('rt-1', session(ApiSession::REFRESH));
    }

    public function test_los_tokens_nunca_aparecen_en_respuestas_ni_en_logs(): void
    {
        $access = $this->jwt(now()->getTimestamp() + 900, 'secreto-at1');
        $this->loginAs($access, 'rt-secreto-inicial');
        $issued = [];
        $this->fakeApi([
            'POST /auth/refresh' => $this->refreshReturns($issued),
            'GET /roles' => fn () => Http::response([], 200),
            'POST /auth/logout' => fn () => Http::response(['message' => 'ok'], 500),
        ]);

        $this->travel(16)->minutes();
        $page = $this->get('/admin/roles');
        $inertia = $this->get('/admin/roles', ['X-Inertia' => 'true', 'X-Inertia-Version' => (string) app(\App\Http\Middleware\HandleInertiaRequests::class)->version(request())]);
        $this->post('/logout');

        $secrets = [$access, 'rt-secreto-inicial', $issued[0]['access_token'], $issued[0]['refresh_token']];
        $bodies = $page->getContent().$inertia->getContent();
        $logText = json_encode($this->logs);

        foreach ($secrets as $secret) {
            $this->assertStringNotContainsString($secret, $bodies);
            $this->assertStringNotContainsString($secret, $logText);
        }
        $this->assertStringNotContainsString('refresh_token', $bodies);
        $this->assertNotEmpty($this->logs, 'se registraron eventos (p. ej. logout no confirmado) sin datos sensibles');
    }
}
