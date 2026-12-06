<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\ActivarCuentaController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * V1-2a — /activar-cuenta. API simulada; se verifica que el token no se filtre a
 * props, sesión (old input), logs ni al HTML, y que no se inicie sesión.
 */
class ActivarCuentaTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://api-seguro.test';

    private const TOKEN = 'TokenDePrueba_0123456789-abcdefghijklmnopq';

    private const PASSWORD = 'clave-nueva-segura-1';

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

    /** @param list<int> $statuses respuestas sucesivas de la API */
    private function fakeActivate(array $statuses): void
    {
        Http::fake(function (Request $request) use (&$statuses) {
            $this->sent[] = ['path' => (string) parse_url($request->url(), PHP_URL_PATH), 'body' => $request->data()];
            $status = array_shift($statuses) ?? 599;

            return $status === 200
                ? Http::response(['code' => 'ACCOUNT_ACTIVATED'], 200)
                : Http::response(['message' => 'El enlace de verificación es inválido o expiró.'], $status);
        });
    }

    private function post_activar(array $override = [])
    {
        return $this->from('/activar-cuenta')->post('/activar-cuenta', array_merge([
            'token' => self::TOKEN,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ], $override));
    }

    private function assertNothingLeaked(): void
    {
        $session = json_encode(session()->all());
        $this->assertStringNotContainsString(self::TOKEN, $session, 'el token quedó en la sesión');
        $this->assertStringNotContainsString(self::PASSWORD, $session, 'la contraseña quedó en la sesión');
        $this->assertFalse(session()->has('_old_input'), 'se guardó old input');
        foreach ($this->logs as $line) {
            $this->assertStringNotContainsString(self::TOKEN, $line);
            $this->assertStringNotContainsString(self::PASSWORD, $line);
        }
    }

    public function test_la_pagina_no_recibe_el_token_y_no_filtra_referer(): void
    {
        Http::fake();
        $response = $this->get('/activar-cuenta?token='.self::TOKEN)
            ->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertInertia(fn (Assert $page) => $page->component('Auth/ActivarCuenta'));

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        // Aunque alguien lo ponga en la query, el servidor no lo devuelve en props.
        $props = json_encode($response->viewData('page')['props']);
        $this->assertStringNotContainsString(self::TOKEN, $props);
        Http::assertNothingSent();
    }

    public function test_token_valido_activa_y_redirige_al_login_sin_iniciar_sesion(): void
    {
        $this->fakeActivate([200]);

        $this->post_activar(['extra' => 'ignorado'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertGuest('web');
        $this->assertSame('/auth/account/activate', $this->sent[0]['path']);
        $this->assertSame([
            'token' => self::TOKEN,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ], $this->sent[0]['body']);
        $this->assertNothingLeaked();
    }

    public function test_token_invalido_muestra_error_generico_sin_guardar_datos(): void
    {
        $this->fakeActivate([400]);

        $this->post_activar()
            ->assertRedirect('/activar-cuenta')
            ->assertSessionHasErrors(['token' => ActivarCuentaController::INVALID_LINK_MESSAGE]);

        $this->assertGuest('web');
        $this->assertNothingLeaked();
    }

    public function test_token_reutilizado_se_rechaza_la_segunda_vez(): void
    {
        $this->fakeActivate([200, 400]);

        $this->post_activar()->assertRedirect(route('login'));
        $this->post_activar()->assertSessionHasErrors(['token' => ActivarCuentaController::INVALID_LINK_MESSAGE]);

        $this->assertCount(2, $this->sent);
        $this->assertNothingLeaked();
    }

    public function test_validacion_local_no_llama_a_la_api(): void
    {
        $this->fakeActivate([]);

        $this->post_activar(['password_confirmation' => 'otra-distinta-1'])->assertSessionHasErrors('password');
        $this->post_activar(['password' => 'corta', 'password_confirmation' => 'corta'])->assertSessionHasErrors('password');
        $this->post_activar(['token' => 'malformado con espacios'])->assertSessionHasErrors('token');
        $this->post_activar(['token' => ''])->assertSessionHasErrors('token');

        $this->assertSame([], $this->sent);
        $this->assertNothingLeaked();
    }

    public function test_limite_y_servicio_caido(): void
    {
        $this->fakeActivate([429]);
        $this->post_activar()->assertSessionHasErrors('general');

        Http::fake(fn () => throw new ConnectionException('sin conexión'));
        $this->post_activar()->assertSessionHasErrors('general');
        $this->assertNothingLeaked();
    }

    public function test_el_registro_publico_no_existe_en_laravel(): void
    {
        Http::fake();
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'x@example.test'])->assertNotFound();
        Http::assertNothingSent();
    }
}
