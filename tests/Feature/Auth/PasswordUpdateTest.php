<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Contrato vigente (reemplaza la prueba de Breeze): no hay cambio de contraseña local en
 * Laravel (las cuentas viven en la API). Pendiente funcional documentado: pantalla para
 * que cada usuario cambie su contraseña vía la API (POST /auth/cambiar-password).
 */
class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_ruta_local_no_existe_y_no_cambia_la_contrasena(): void
    {
        $this->assertFalse(Route::has('password.update'));
        $user = User::factory()->create();
        $hash = $user->password;
        $this->actingAs($user)->put('/password', ['current_password' => 'password', 'password' => 'nueva-clave-1', 'password_confirmation' => 'nueva-clave-1'])
            ->assertNotFound();
        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_tampoco_con_una_contrasena_actual_incorrecta(): void
    {
        $user = User::factory()->create();
        $hash = $user->password;
        $this->actingAs($user)->put('/password', ['current_password' => 'incorrecta', 'password' => 'nueva-clave-1', 'password_confirmation' => 'nueva-clave-1'])
            ->assertNotFound();
        $this->assertSame($hash, $user->fresh()->password);
    }
}
