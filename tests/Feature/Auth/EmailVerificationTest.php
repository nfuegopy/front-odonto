<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Contrato vigente (reemplaza la prueba de Breeze): no hay verificación de correo local.
 * El correo se confirma al aceptar la invitación de la API (InvitacionTest).
 */
class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_rutas_de_verificacion_local_no_existen(): void
    {
        $this->assertFalse(Route::has('verification.notice'));
        $this->assertFalse(Route::has('verification.verify'));
        $this->assertFalse(Route::has('verification.send'));
        $this->assertTrue(Route::has('invitacion'));
    }

    public function test_pantalla_de_verificacion_no_disponible_para_un_usuario_sin_verificar(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->get('/verify-email')->assertNotFound();
    }

    public function test_un_enlace_de_verificacion_estilo_breeze_no_verifica_nada(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->get('/verify-email/'.$user->id.'/'.sha1($user->email))->assertNotFound();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
