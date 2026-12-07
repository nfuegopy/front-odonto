<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RecuperarContrasenaController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    // Estas son las rutas de LOGIN, las dejamos
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    // Recuperación de contraseña sobre /auth/forgot-password y /auth/reset-password de la API.
    Route::get('olvide-contrasena', [RecuperarContrasenaController::class, 'create'])->name('password.request');
    Route::post('olvide-contrasena', [RecuperarContrasenaController::class, 'store'])
        ->middleware('throttle:5,1')->name('password.email');
    Route::get('restablecer-contrasena', [RecuperarContrasenaController::class, 'edit'])->name('password.reset');
    Route::post('restablecer-contrasena', [RecuperarContrasenaController::class, 'update'])
        ->middleware('throttle:10,1')->name('password.store');
});

Route::middleware('auth')->group(function () {

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
