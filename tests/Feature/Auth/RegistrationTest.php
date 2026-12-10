<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Contrato vigente (reemplaza la prueba de Breeze): el registro público está CERRADO.
 * El alta de personal es solo por invitación (decisión del propietario, 06/12/2026;
 * flujo cubierto en InvitacionTest y ActivarCuentaTest).
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_existe_pantalla_de_registro_publico(): void
    {
        $this->assertFalse(Route::has('register'));
        $this->get('/register')->assertNotFound();
    }

    public function test_un_post_de_registro_no_crea_usuarios_ni_inicia_sesion(): void
    {
        $this->post('/register', ['name' => 'Test User', 'email' => 'test@example.com', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertNotFound();
        $this->assertGuest();
        $this->assertSame(0, User::count());
    }
}
