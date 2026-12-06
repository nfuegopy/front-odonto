<?php

use App\Http\Controllers\Admin\GrupoMenuController;
use App\Http\Controllers\Admin\PersonaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\MenuRolesController;
use App\Http\Controllers\Admin\PersonaDocumentoController;
use App\Http\Controllers\Admin\RolesController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\Auth\ActivarCuentaController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Parametros\CiudadController;
use App\Http\Controllers\Parametros\DepartamentoController;
use App\Http\Controllers\Parametros\PaisController;
use App\Http\Controllers\Parametros\TipoDocumentoController;
use App\Http\Controllers\PermisosController;
use App\Http\Controllers\Plataforma\ClinicaController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes (Core System)
|--------------------------------------------------------------------------
*/

// 1. Redirección directa al Login (Ya no existe Welcome Page pública)
Route::get('/', [AuthenticatedSessionController::class, 'create']);

// 2. Rutas Protegidas (Requieren Login)
Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard Principal
    Route::get('/dashboard', function () {
        return Inertia::render('Admin/Dashboard');
    })->name('dashboard');

    // API interna para obtener menú según permisos
    Route::get('/api/menu', [PermisosController::class, 'obtenerMenuParaRol'])->name('api.menu');

    // --- GRUPO ADMIN (Gestión de Usuarios y Accesos) ---
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('roles', RolesController::class)->only(['index', 'store', 'update', 'destroy'])->names('roles');
        Route::resource('menu-grupo', GrupoMenuController::class)->only(['index', 'store', 'update', 'destroy'])->names('grupo-menu');
        Route::resource('menu', MenuController::class)->only(['index', 'store', 'update', 'destroy'])->names('menu');
        Route::resource('menuroles', MenuRolesController::class)->only(['index', 'store', 'update', 'destroy'])->names('menuroles');
        Route::resource('usuario', UsuarioController::class)->only(['index', 'store', 'update', 'destroy'])->names('usuario');
        Route::resource('personadocumento', PersonaDocumentoController::class)->only(['index', 'store', 'update', 'destroy'])->names('personadocumento');
        Route::resource('persona', PersonaController::class)->only(['index', 'store', 'update', 'destroy'])->names('persona');
    });

    // --- GRUPO PARAMETROS (Geografía y Documentos) ---
    Route::prefix('parametros')->name('parametros.')->group(function () {
        Route::resource('tipodocumento', TipoDocumentoController::class)->only(['index', 'store', 'update', 'destroy'])->names('tipodocumento');
        Route::resource('pais', PaisController::class)->only(['index', 'store', 'update', 'destroy'])->names('pais');
        Route::resource('departamento', DepartamentoController::class)->only(['index', 'store', 'update', 'destroy'])->names('departamento');
        Route::resource('ciudad', CiudadController::class)->only(['index', 'store', 'update', 'destroy'])->names('ciudad');
    });

});

// --- PLATAFORMA (V1-8): solo platform_admin. La API revalida en cada petición. ---
Route::middleware(['auth', 'verified', 'platform.admin'])
    ->prefix('plataforma')->name('plataforma.')->group(function () {
        Route::get('clinicas', [ClinicaController::class, 'index'])->name('clinicas.index');
        Route::post('clinicas', [ClinicaController::class, 'store'])
            ->middleware('throttle:20,1')->name('clinicas.store');
        Route::get('clinicas/{clinica}', [ClinicaController::class, 'show'])
            ->whereNumber('clinica')->name('clinicas.show');
    });

// --- Activación de cuenta (V1-2a): pública, el token viaja en el fragmento y en el POST. ---
Route::get('/activar-cuenta', [ActivarCuentaController::class, 'create'])->name('activar-cuenta');
Route::post('/activar-cuenta', [ActivarCuentaController::class, 'store'])
    ->middleware('throttle:10,1')->name('activar-cuenta.store');

// 3. Rutas de Autenticación (Login, Logout, Password Reset)
require __DIR__.'/auth.php';
