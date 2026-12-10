<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Contrato vigente (reemplaza la prueba de Breeze): no hay perfil local editable en Laravel.
 * Las cuentas y sus datos los administra la API; Laravel no debe permitir editarlos ni borrarlos.
 */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_hay_pagina_de_perfil(): void
    {
        $this->assertFalse(Route::has('profile.edit'));
        $this->actingAs(User::factory()->create())->get('/profile')->assertNotFound();
    }

    public function test_no_se_pueden_editar_datos_por_la_ruta_vieja(): void
    {
        $user = User::factory()->create(['name' => 'Original', 'email' => 'original@example.test']);
        $this->actingAs($user)->patch('/profile', ['name' => 'Cambiado', 'email' => 'cambiado@example.test'])->assertNotFound();
        $fresh = $user->fresh();
        $this->assertSame('Original', $fresh->name);
        $this->assertSame('original@example.test', $fresh->email);
    }

    public function test_el_estado_de_verificacion_no_se_altera(): void
    {
        $user = User::factory()->create();
        $verificado = $user->email_verified_at?->toIso8601String();
        $this->actingAs($user)->patch('/profile', ['name' => 'Otro', 'email' => $user->email])->assertNotFound();
        $this->assertSame($verificado, $user->fresh()->email_verified_at?->toIso8601String());
    }

    public function test_no_se_puede_borrar_la_cuenta_por_la_ruta_vieja(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertNotFound();
        $this->assertNotNull($user->fresh());
    }

    public function test_tampoco_con_una_contrasena_incorrecta(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->delete('/profile', ['password' => 'incorrecta'])->assertNotFound();
        $this->assertNotNull($user->fresh());
    }
}
