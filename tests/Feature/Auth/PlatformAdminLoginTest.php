<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Helpers\ApiSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * V1-7a — Login compatible con platform_admin. Los roles de plataforma salen SOLO de
 * GET /auth/me (API), consultado con el access token recién emitido.
 */
class PlatformAdminLoginTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://api-seguro.test';

    /** @var list<array{path: string, bearer: ?string}> */
    private array $sent = [];

    private string $access;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api_seguro.url' => self::API]);
        $this->withoutVite();
        Http::preventStrayRequests();
        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        $this->access = $b64(['alg' => 'HS256']).'.'.$b64(['sub' => 1, 'authz_version' => 2, 'exp' => time() + 900]).'.firma';
    }

    /**
     * @param  array|null  $rol  rol global heredado en la respuesta de login
     * @param  mixed  $me  platform_roles devueltos por /auth/me, o un int = código de error
     */
    private function fakeApi(?array $rol, mixed $me): void
    {
        Http::fake(function (Request $request) use ($rol, $me) {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);
            $auth = $request->header('Authorization')[0] ?? null;
            $this->sent[] = ['path' => $path, 'bearer' => $auth ? Str::after($auth, 'Bearer ') : null];

            if ($path === '/auth/login') {
                return Http::response([
                    'access_token' => $this->access,
                    'refresh_token' => 'rt-login',
                    'user' => ['id' => 1, 'email' => 'ana@example.test', 'nombre' => 'Ana', 'apellido' => 'Prueba', 'rol' => $rol],
                ]);
            }
            if ($path === '/auth/me') {
                return is_int($me)
                    ? Http::response(['message' => 'error'], $me)
                    : Http::response(['id' => 1, 'email' => 'ana@example.test', 'platform_roles' => $me]);
            }

            return Http::response(['message' => 'no simulado'], 599);
        });
    }

    private function login(array $extra = [])
    {
        return $this->post('/login', array_merge(['email' => 'ana@example.test', 'password' => 'clave-correcta-1'], $extra));
    }

    public function test_platform_admin_sin_rol_global_ingresa(): void
    {
        $this->fakeApi(null, ['platform_admin']);

        $this->login()->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated('web');
        $this->assertSame(['platform_admin'], session('user_from_api.platform_roles'));
        // /auth/me se consulta con el token recién emitido, no con datos del navegador.
        $me = array_values(array_filter($this->sent, fn ($c) => $c['path'] === '/auth/me'));
        $this->assertCount(1, $me);
        $this->assertSame($this->access, $me[0]['bearer']);
        $this->assertSame($this->access, session(ApiSession::ACCESS));
    }

    public function test_usuario_sin_rol_de_plataforma_ni_rol_heredado_es_rechazado(): void
    {
        $this->fakeApi(null, []);

        $this->from('/login')->login()->assertSessionHasErrors(['email' => AuthenticatedSessionController::SIN_ACCESO]);
        $this->assertGuest('web');
        $this->assertFalse(session()->has(ApiSession::ACCESS));
    }

    public function test_rol_de_plataforma_revocado_no_habilita_el_ingreso(): void
    {
        // La API ya no lo informa como activo: /auth/me devuelve [].
        $this->fakeApi(['id' => 3, 'nombre' => 'Recepción'], []);

        $this->from('/login')->login()->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_roles_enviados_por_el_navegador_se_ignoran(): void
    {
        $this->fakeApi(null, []);

        $this->from('/login')
            ->login(['platform_roles' => ['platform_admin'], 'rol' => ['nombre' => 'Administrador']])
            ->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_platform_admin_con_otro_rol_heredado_tambien_ingresa(): void
    {
        $this->fakeApi(['id' => 3, 'nombre' => 'Recepción'], ['platform_admin']);

        $this->login()->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated('web');
    }

    public function test_administrador_heredado_sigue_ingresando_aunque_me_falle(): void
    {
        $this->fakeApi(['id' => 1, 'nombre' => 'Administrador'], 500);

        $this->login()->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated('web');
        $this->assertSame([], session('user_from_api.platform_roles'));
    }

    public function test_si_me_falla_un_usuario_no_heredado_no_ingresa(): void
    {
        $this->fakeApi(null, 503);

        $this->from('/login')->login()
            ->assertSessionHasErrors(['email' => 'No se pudo completar el inicio de sesión. Intente nuevamente más tarde.']);
        $this->assertGuest('web');
    }

    public function test_respuesta_de_me_malformada_no_concede_acceso(): void
    {
        $this->fakeApi(null, 'platform_admin'); // string en lugar de lista

        $this->from('/login')->login()->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_los_tokens_no_aparecen_en_la_pagina_siguiente(): void
    {
        $this->fakeApi(null, ['platform_admin']);
        $this->login();

        Http::fake(); // el dashboard no debe necesitar la API para el admin sin rol heredado
        $html = $this->get('/dashboard')->assertOk()->getContent();
        $this->assertStringNotContainsString($this->access, $html);
        $this->assertStringNotContainsString('rt-login', $html);
        $this->assertStringContainsString('&quot;isAdmin&quot;:true', $html);
    }
}
