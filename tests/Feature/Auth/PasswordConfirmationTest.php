<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Contrato vigente (reemplaza la prueba de Breeze): no hay confirmación de contraseña local. */
class PasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_ruta_de_confirmacion_no_existe(): void
    {
        $this->assertFalse(Route::has('password.confirm'));
        $this->actingAs(User::factory()->create())->get('/confirm-password')->assertNotFound();
    }

    public function test_confirmar_con_la_contrasena_correcta_no_tiene_efecto(): void
    {
        $this->actingAs(User::factory()->create())->post('/confirm-password', ['password' => 'password'])->assertNotFound();
        $this->assertNull(session('auth.password_confirmed_at'));
    }

    public function test_confirmar_con_una_contrasena_incorrecta_tampoco(): void
    {
        $this->actingAs(User::factory()->create())->post('/confirm-password', ['password' => 'incorrecta'])->assertNotFound();
        $this->assertNull(session('auth.password_confirmed_at'));
    }
}
