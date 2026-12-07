<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\InvitacionController;
use App\Http\Helpers\ApiSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * INV-2 — /invitacion: vista previa y aceptación. El token no debe filtrarse a props,
 * sesión ni logs; la cuenta existente acepta con el JWT de su sesión.
 */
class InvitacionTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'InvitacionPrueba_0123456789-abcdefghijklmno';

    private const PASSWORD = 'clave-de-invitacion-7';

    /** @var list<array{path: string, body: array, bearer: ?string}> */
    private array $sent = [];

    /** @var list<string> */
    private array $logs = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api_seguro.url' => 'http://api-seguro.test']);
        $this->withoutVite();
        Http::preventStrayRequests();
        Event::listen(MessageLogged::class, fn (MessageLogged $e) => $this->logs[] = $e->message.json_encode($e->context));
    }

    private int $status = 200;

    private array $json = [];

    private bool $faked = false;

    /** Un único stub que responde según el último estado configurado. */
    private function fakeApi(int $status, array $json = []): void
    {
        $this->status = $status;
        $this->json = $json;
        if ($this->faked) {
            return;
        }
        $this->faked = true;
        Http::fake(function (Request $r) {
            $status = $this->status;
            $json = $this->json;
            $auth = $r->header('Authorization')[0] ?? null;
            $this->sent[] = ['path' => (string) parse_url($r->url(), PHP_URL_PATH), 'body' => $r->data(), 'bearer' => $auth ? Str::after($auth, 'Bearer ') : null];

            return Http::response($json ?: ['message' => 'x'], $status);
        });
    }

    private function assertNothingLeaked(): void
    {
        $session = json_encode(session()->all());
        $this->assertStringNotContainsString(self::TOKEN, $session);
        $this->assertStringNotContainsString(self::PASSWORD, $session);
        foreach ($this->logs as $l) {
            $this->assertStringNotContainsString(self::TOKEN, $l);
        }
    }

    public function test_la_pagina_no_recibe_el_token(): void
    {
        Http::fake();
        $res = $this->get('/invitacion?token='.self::TOKEN)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertInertia(fn (Assert $p) => $p->component('Auth/AceptarInvitacion')->where('hasSession', false));
        $this->assertStringNotContainsString(self::TOKEN, json_encode($res->viewData('page')['props']));
        Http::assertNothingSent();
    }

    public function test_vista_previa_devuelve_solo_datos_publicos(): void
    {
        $this->fakeApi(200, ['clinic_name' => 'Clinica Mia', 'roles' => [['code' => 'clinic_admin', 'name' => 'Administrador de clínica']], 'email_hint' => 'n***@e***.test', 'expires_at' => '2026-12-09T15:00:00Z', 'needs_password' => true, 'extra' => 'x']);
        $this->postJson('/invitacion/vista-previa', ['token' => self::TOKEN])->assertOk()->assertExactJson([
            'clinic_name' => 'Clinica Mia', 'roles' => ['Administrador de clínica'], 'email_hint' => 'n***@e***.test', 'expires_at' => '2026-12-09T15:00:00Z', 'needs_password' => true,
        ]);
        $this->assertSame(['token' => self::TOKEN], $this->sent[0]['body']);
    }

    public function test_vista_previa_invalida(): void
    {
        $this->fakeApi(400);
        $this->postJson('/invitacion/vista-previa', ['token' => self::TOKEN])->assertStatus(400)->assertJson(['message' => InvitacionController::INVALID_MESSAGE]);
        $this->postJson('/invitacion/vista-previa', ['token' => 'corto'])->assertStatus(400);
        $this->assertCount(1, $this->sent);
    }

    public function test_cuenta_nueva_acepta_con_contrasena_y_va_al_login(): void
    {
        $this->fakeApi(200, ['clinic_name' => 'Clinica Mia', 'account_activated' => true]);
        $this->from('/invitacion')->post('/invitacion/aceptar', ['token' => self::TOKEN, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])
            ->assertRedirect(route('login'))->assertSessionHas('status');
        $this->assertSame(['token' => self::TOKEN, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD], $this->sent[0]['body']);
        $this->assertNull($this->sent[0]['bearer']);
        $this->assertGuest('web');
        $this->assertNothingLeaked();
    }

    public function test_cuenta_existente_acepta_con_el_jwt_de_su_sesion(): void
    {
        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        $access = $b64(['alg' => 'HS256']).'.'.$b64(['sub' => 2, 'authz_version' => 1, 'exp' => time() + 900]).'.firma';
        $this->actingAs(User::factory()->create())->withSession([ApiSession::ACCESS => $access, ApiSession::REFRESH => 'rt', ApiSession::EXPIRES => ApiSession::expirationOf($access), 'user_from_api' => ['id' => 2, 'rol' => null, 'platform_roles' => []], 'menu_grupos' => []]);
        $this->fakeApi(200, ['clinic_name' => 'Clinica Mia', 'account_activated' => false]);

        $this->from('/invitacion')->post('/invitacion/aceptar', ['token' => self::TOKEN])
            ->assertRedirect(route('dashboard'))->assertSessionHas('success', 'Te sumaste a Clinica Mia.');
        $this->assertSame($access, $this->sent[0]['bearer']);
        $this->assertSame(['token' => self::TOKEN], $this->sent[0]['body']);
    }

    public function test_mensajes_de_error_de_la_aceptacion(): void
    {
        foreach ([
            400 => ['token', InvitacionController::INVALID_MESSAGE],
            401 => ['general', 'Esta invitación es para una cuenta existente: iniciá sesión con esa cuenta y volvé a abrir el enlace del correo.'],
            403 => ['general', 'La invitación corresponde a otra cuenta. Cerrá sesión e ingresá con la cuenta invitada.'],
        ] as $status => [$field, $message]) {
            $this->fakeApi($status);
            $this->from('/invitacion')->post('/invitacion/aceptar', ['token' => self::TOKEN, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])
                ->assertSessionHasErrors([$field => $message]);
        }
        $this->fakeApi(409, ['message' => 'Ya sos miembro de esta clínica.']);
        $this->from('/invitacion')->post('/invitacion/aceptar', ['token' => self::TOKEN])->assertSessionHasErrors(['general' => 'Ya sos miembro de esta clínica.']);
        $this->assertNothingLeaked();
    }

    public function test_validacion_local_no_llama_al_api(): void
    {
        $this->fakeApi(200);
        $this->from('/invitacion')->post('/invitacion/aceptar', ['token' => 'con espacios'])->assertSessionHasErrors('token');
        $this->from('/invitacion')->post('/invitacion/aceptar', ['token' => self::TOKEN, 'password' => self::PASSWORD, 'password_confirmation' => 'otra-distinta-9'])->assertSessionHasErrors('password');
        $this->assertSame([], $this->sent);
        $this->assertNothingLeaked();
    }
}
