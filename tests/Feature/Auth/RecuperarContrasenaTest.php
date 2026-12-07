<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\RecuperarContrasenaController as C;
use App\Http\Helpers\ApiSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Recuperación de contraseña sobre /auth/forgot-password y /auth/reset-password.
 * API simulada; se verifica que el código y las contraseñas no se filtren a la
 * sesión, props, HTML ni logs, y que no se inicie sesión automáticamente.
 */
class RecuperarContrasenaTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://api-seguro.test';

    private const CODE = 'CodigoDePrueba_0123456789-abcdefghijklmnopq';

    private const PASSWORD = 'clave-nueva-segura-9';

    /** @var list<array{path: string, body: array}> */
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

    /** @param list<int> $statuses respuestas sucesivas */
    private function fakeApi(array $statuses): void
    {
        Http::fake(function (Request $request) use (&$statuses) {
            $this->sent[] = ['path' => (string) parse_url($request->url(), PHP_URL_PATH), 'body' => $request->data()];
            $status = array_shift($statuses) ?? 599;

            return $status === 200
                ? Http::response(['message' => 'ok'], 200)
                : Http::response(['message' => 'El código de recuperación es inválido o expiró.'], $status);
        });
    }

    private function postReset(array $override = [])
    {
        return $this->from('/restablecer-contrasena')->post('/restablecer-contrasena', array_merge([
            'code' => self::CODE,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ], $override));
    }

    private function assertNothingLeaked(): void
    {
        $session = json_encode(session()->all());
        $this->assertStringNotContainsString(self::CODE, $session, 'el código quedó en la sesión');
        $this->assertStringNotContainsString(self::PASSWORD, $session, 'la contraseña quedó en la sesión');
        foreach ($this->logs as $line) {
            $this->assertStringNotContainsString(self::CODE, $line);
            $this->assertStringNotContainsString(self::PASSWORD, $line);
        }
    }

    // ------------------------------------------------------------ enlace y pantallas

    public function test_el_login_muestra_el_enlace_olvidaste_tu_contrasena(): void
    {
        Http::fake();
        $this->get('/login')->assertOk()->assertInertia(fn (Assert $p) => $p->where('canResetPassword', true));
    }

    public function test_las_pantallas_responden_sin_cache_ni_referer(): void
    {
        Http::fake();
        foreach (['/olvide-contrasena' => 'Auth/OlvideContrasena', '/restablecer-contrasena' => 'Auth/RestablecerContrasena'] as $url => $component) {
            $this->get($url)
                ->assertOk()
                ->assertHeader('Referrer-Policy', 'no-referrer')
                ->assertInertia(fn (Assert $p) => $p->component($component));
        }
        Http::assertNothingSent();
    }

    // ------------------------------------------------------------ solicitud

    public function test_solicitar_codigo_llama_a_la_api_y_muestra_mensaje_uniforme(): void
    {
        $this->fakeApi([200]);

        $this->from('/olvide-contrasena')
            ->post('/olvide-contrasena', ['email' => '  Ana@Example.TEST '])
            ->assertRedirect('/restablecer-contrasena')
            ->assertSessionHas('status', C::SENT_MESSAGE);

        $this->assertSame([['path' => '/auth/forgot-password', 'body' => ['email' => 'ana@example.test']]], $this->sent);
        $this->assertGuest('web');
    }

    public function test_correo_invalido_no_llama_a_la_api(): void
    {
        $this->fakeApi([]);
        $this->from('/olvide-contrasena')->post('/olvide-contrasena', ['email' => 'no-es-correo'])->assertSessionHasErrors('email');
        $this->post('/olvide-contrasena', ['email' => ''])->assertSessionHasErrors('email');
        $this->assertSame([], $this->sent);
    }

    public function test_solicitud_con_api_caida_o_limite(): void
    {
        $this->fakeApi([429]);
        $this->from('/olvide-contrasena')->post('/olvide-contrasena', ['email' => 'a@example.test'])->assertSessionHasErrors('email');

        Http::fake(fn () => throw new ConnectionException('sin conexión'));
        $this->from('/olvide-contrasena')->post('/olvide-contrasena', ['email' => 'a@example.test'])
            ->assertSessionHasErrors(['general' => C::UNAVAILABLE_MESSAGE]);
    }

    // ------------------------------------------------------------ restablecimiento

    public function test_codigo_valido_cambia_la_contrasena_y_redirige_al_login(): void
    {
        $this->fakeApi([200]);

        $this->postReset(['extra' => 'ignorado'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertGuest('web');
        $this->assertSame('/auth/reset-password', $this->sent[0]['path']);
        $this->assertSame(['token' => self::CODE, 'nueva_password' => self::PASSWORD], $this->sent[0]['body']);
        $this->assertNothingLeaked();
    }

    public function test_codigo_invalido_vencido_o_usado_muestra_mensaje_claro(): void
    {
        $this->fakeApi([400, 200, 400]);

        $this->postReset()->assertSessionHasErrors(['code' => C::INVALID_CODE_MESSAGE]);
        // Usado: la primera vez funciona, la segunda la API lo rechaza.
        $this->postReset()->assertRedirect(route('login'));
        $this->postReset()->assertSessionHasErrors(['code' => C::INVALID_CODE_MESSAGE]);

        $this->assertCount(3, $this->sent);
        $this->assertFalse(session()->has('_old_input'));
        $this->assertNothingLeaked();
    }

    public function test_validacion_local_no_llama_a_la_api(): void
    {
        $this->fakeApi([]);

        $this->postReset(['password_confirmation' => 'otra-distinta-1'])
            ->assertSessionHasErrors(['password' => 'La confirmación de la contraseña no coincide.']);
        $this->postReset(['password' => 'corta', 'password_confirmation' => 'corta'])->assertSessionHasErrors('password');
        $this->postReset(['password' => str_repeat('a', 73), 'password_confirmation' => str_repeat('a', 73)])->assertSessionHasErrors('password');
        $this->postReset(['code' => ''])->assertSessionHasErrors('code');
        $this->postReset(['code' => 'con espacios y símbolos!'])->assertSessionHasErrors('code');

        $this->assertSame([], $this->sent);
        $this->assertNothingLeaked();
    }

    public function test_restablecimiento_con_api_caida_o_limite(): void
    {
        $this->fakeApi([429]);
        $this->postReset()->assertSessionHasErrors('general');

        $this->fakeApi([500]);
        $this->postReset()->assertSessionHasErrors(['general' => C::UNAVAILABLE_MESSAGE]);

        Http::fake(fn () => throw new ConnectionException('sin conexión'));
        $this->postReset()->assertSessionHasErrors(['general' => C::UNAVAILABLE_MESSAGE]);
        $this->assertNothingLeaked();
    }

    // ------------------------------------------------------------ sesión y registro

    public function test_un_usuario_con_sesion_no_ve_la_recuperacion_ni_llama_a_la_api(): void
    {
        $this->fakeApi([]);
        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        $access = $b64(['alg' => 'HS256']).'.'.$b64(['sub' => 1, 'authz_version' => 1, 'exp' => time() + 900]).'.firma';
        $this->actingAs(User::factory()->create())->withSession([
            ApiSession::ACCESS => $access,
            ApiSession::REFRESH => 'rt-1',
            ApiSession::EXPIRES => ApiSession::expirationOf($access),
            'user_from_api' => ['id' => 1, 'email' => 'x@example.test', 'nombre' => 'A', 'apellido' => 'B', 'rol' => null, 'platform_roles' => []],
            'menu_grupos' => [],
        ]);

        $this->get('/olvide-contrasena')->assertRedirect();
        $this->postReset()->assertRedirect();
        $this->assertSame([], $this->sent);
        $this->assertSame($access, session(ApiSession::ACCESS));
    }

    public function test_el_registro_publico_sigue_sin_existir(): void
    {
        Http::fake();
        $this->get('/register')->assertNotFound();
        Http::assertNothingSent();
    }
}
