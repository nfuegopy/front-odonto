<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Contrato vigente (reemplaza la prueba de Breeze): la recuperación se hace contra la API en
 * /olvide-contrasena y /restablecer-contrasena (RecuperarContrasenaTest). Las rutas locales
 * de Breeze ya no existen y no envían correos ni cambian contraseñas.
 */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_rutas_nombradas_apuntan_al_flujo_de_la_api(): void
    {
        $this->assertStringEndsWith('/olvide-contrasena', route('password.request'));
        $this->assertStringEndsWith('/restablecer-contrasena', route('password.reset'));
        $this->get('/olvide-contrasena')->assertOk();
    }

    public function test_la_pantalla_de_breeze_ya_no_existe(): void
    {
        $this->get('/forgot-password')->assertNotFound();
    }

    public function test_pedir_un_enlace_por_la_ruta_vieja_no_envia_correos(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertNotFound();
        Notification::assertNothingSent();
    }

    public function test_restablecer_por_la_ruta_vieja_no_cambia_la_contrasena(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $hash = $user->password;
        $this->get('/reset-password/token-falso')->assertNotFound();
        $this->post('/reset-password', ['token' => 'token-falso', 'email' => $user->email, 'password' => 'nueva-clave-1', 'password_confirmation' => 'nueva-clave-1'])->assertNotFound();
        $this->assertSame($hash, $user->fresh()->password);
        Notification::assertNothingSentTo($user, ResetPassword::class);
    }
}
