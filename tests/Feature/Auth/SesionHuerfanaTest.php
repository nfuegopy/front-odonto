<?php

namespace Tests\Feature\Auth;

use App\Http\Helpers\ApiSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Regresión (07/12/2026): la sesión del servidor vencía y la cookie "Recordarme"
 * restauraba solo el usuario Laravel, sin tokens ni roles de la API. El panel quedaba
 * "logueado" a medias: sin menú de Plataforma y con 403 en /plataforma/*.
 * Ahora se cierra la sesión local y se pide iniciar sesión (mismo mensaje de SES-01).
 */
class SesionHuerfanaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api_seguro.url' => 'http://api-seguro.test']);
        $this->withoutVite();
        Http::preventStrayRequests();
        Http::fake();
    }

    public function test_usuario_restaurado_sin_sesion_de_api_va_al_login_con_aviso(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', ApiSession::EXPIRED_MESSAGE);
        $this->assertGuest('web');
        Http::assertNothingSent();
    }

    public function test_en_plataforma_redirige_al_login_en_vez_de_403(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/plataforma/clinicas')->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_una_escritura_huerfana_redirige_con_303(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/plataforma/clinicas', ['name' => 'X'])->assertStatus(303)->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_con_sesion_de_api_no_cambia_nada(): void
    {
        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        $access = $b64(['alg' => 'HS256']).'.'.$b64(['sub' => 1, 'authz_version' => 1, 'exp' => time() + 900]).'.firma';
        $this->actingAs(User::factory()->create())->withSession([
            ApiSession::ACCESS => $access,
            ApiSession::REFRESH => 'rt',
            ApiSession::EXPIRES => ApiSession::expirationOf($access),
            'user_from_api' => ['id' => 1, 'rol' => null, 'platform_roles' => ['platform_admin']],
            'menu_grupos' => [],
        ]);
        $this->get('/dashboard')->assertOk();
        $this->assertAuthenticated('web');
    }

    public function test_paginas_publicas_no_se_ven_afectadas_para_invitados(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/activar-cuenta')->assertOk();
        $this->get('/invitacion')->assertOk();
    }
}
