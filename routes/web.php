<?php

use App\Http\Controllers\Admin\GrupoMenuController;
use App\Http\Controllers\Admin\PersonaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\MenuRolesController;
use App\Http\Controllers\Admin\PersonaDocumentoController;
use App\Http\Controllers\Admin\RolesController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Negocio\AsignacionContableController;
use App\Http\Controllers\Negocio\ComprobanteController;
use App\Http\Controllers\Negocio\ComprobanteVentaController;
use App\Http\Controllers\Negocio\ContribuyenteController;
use App\Http\Controllers\Cobranzas\SuscripcionController;
use App\Http\Controllers\Cobranzas\CuotaPagoController;
use App\Http\Controllers\Parametros\CiudadController;
use App\Http\Controllers\Parametros\DepartamentoController;
use App\Http\Controllers\Parametros\PaisController;
use App\Http\Controllers\Parametros\TipoDocumentoController;
use App\Http\Controllers\PermisosController;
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

    // --- GRUPO NEGOCIO ---
    Route::prefix('negocio')->name('negocio.')->group(function () {
        Route::resource('contribuyentes', ContribuyenteController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('contribuyentes');
        Route::resource('asignaciones-contables', AsignacionContableController::class)
            ->only(['index', 'store', 'destroy'])
            ->names('asignaciones-contables');
        Route::resource('comprobantes', ComprobanteController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('comprobantes');
        Route::post('comprobantes/{id}/reclamar', [ComprobanteController::class, 'reclamar'])
            ->name('comprobantes.reclamar');
        Route::resource('comprobantes-ventas', ComprobanteVentaController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('comprobantes-ventas');
        Route::post('comprobantes-ventas/{id}/reclamar', [ComprobanteVentaController::class, 'reclamar'])
            ->name('comprobantes-ventas.reclamar');
    });

    // --- GRUPO COBRANZAS ---
    Route::prefix('cobranzas')->name('cobranzas.')->group(function () {
        Route::resource('suscripciones', SuscripcionController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('suscripciones');
        Route::resource('cuotas-pagos', CuotaPagoController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('cuotas-pagos');
    });

    // --- GRUPO PARAMETROS (Geografía y Documentos) ---
    Route::prefix('parametros')->name('parametros.')->group(function () {
        Route::resource('tipodocumento', TipoDocumentoController::class)->only(['index', 'store', 'update', 'destroy'])->names('tipodocumento');
        Route::resource('pais', PaisController::class)->only(['index', 'store', 'update', 'destroy'])->names('pais');
        Route::resource('departamento', DepartamentoController::class)->only(['index', 'store', 'update', 'destroy'])->names('departamento');
        Route::resource('ciudad', CiudadController::class)->only(['index', 'store', 'update', 'destroy'])->names('ciudad');
    });

});

// 3. Rutas de Autenticación (Login, Logout, Password Reset)
require __DIR__.'/auth.php';
