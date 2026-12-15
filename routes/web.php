<?php

use App\Http\Controllers\Admin\GrupoMenuController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\MenuRolesController;
use App\Http\Controllers\Admin\PersonaController;
use App\Http\Controllers\Admin\PersonaDocumentoController;
use App\Http\Controllers\Admin\RolesController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\Auth\ActivarCuentaController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\InvitacionController;
use App\Http\Controllers\Clinica\AgendaController;
use App\Http\Controllers\Clinica\ContextoController;
use App\Http\Controllers\Clinica\EmpleadosController;
use App\Http\Controllers\Clinica\FichaClinicaController;
use App\Http\Controllers\Clinica\MiembrosController;
use App\Http\Controllers\Clinica\OdontogramaController;
use App\Http\Controllers\Clinica\OdontologiaController;
use App\Http\Controllers\Clinica\PacientesController;
use App\Http\Controllers\Clinica\PeriodontogramaController;
use App\Http\Controllers\Clinica\ProcedimientosController;
use App\Http\Controllers\Clinica\ProfesionalesController;
use App\Http\Controllers\Clinica\TratamientosController;
use App\Http\Controllers\Parametros\CiudadController;
use App\Http\Controllers\Parametros\DepartamentoController;
use App\Http\Controllers\Parametros\PaisController;
use App\Http\Controllers\Parametros\TipoDocumentoController;
use App\Http\Controllers\PermisosController;
use App\Http\Controllers\Plataforma\CatalogosClinicosController;
use App\Http\Controllers\Plataforma\ClinicaController;
use App\Http\Controllers\Plataforma\RolesController as PlataformaRolesController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes (Core System)
|--------------------------------------------------------------------------
*/

// 1. Raíz: login para invitados; con sesión abierta va al inicio (nunca muestra el login).
Route::get('/', [AuthenticatedSessionController::class, 'create'])->middleware('guest');

// 2. Rutas Protegidas (Requieren Login)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/catalogos/ciudades', fn () => response()->json(
        \App\Http\Helpers\ApiHelper::getAsUser('ciudad')->json()
    ))->name('catalogos.ciudades');

    // Dashboard Principal (V1-7: refresca la clínica elegida si hay una).
    Route::get('/dashboard', function () {
        return Inertia::render('Admin/Dashboard', [
            'proximasIncorporaciones' => config('tesaia.proximas_incorporaciones') === true,
        ]);
    })->middleware('clinic:optional')->name('dashboard');

    // V1-7 — Selector de clínica (lista y confirmación desde la API).
    Route::get('/clinica/seleccionar', [ContextoController::class, 'create'])->name('clinica.seleccionar');
    Route::post('/clinica/seleccionar', [ContextoController::class, 'store'])
        ->middleware('throttle:30,1')->name('clinica.seleccionar.store');

    // V1-7 — Rutas de la clínica elegida (la API revalida X-Clinic-Id en cada petición).
    Route::middleware('clinic')->prefix('clinica')->name('clinica.')->group(function () {
        Route::get('miembros', [MiembrosController::class, 'index'])->name('miembros');

        // V2 — Pacientes (persona de clínica + rol paciente).
        Route::get('pacientes', [PacientesController::class, 'index'])->name('pacientes.index');
        Route::get('pacientes/candidatos', [PacientesController::class, 'candidatos'])
            ->middleware('throttle:60,1')->name('pacientes.candidatos');
        Route::post('pacientes', [PacientesController::class, 'store'])
            ->middleware('throttle:30,1')->name('pacientes.store');
        Route::patch('pacientes/{paciente}', [PacientesController::class, 'update'])
            ->whereNumber('paciente')->middleware('throttle:30,1')->name('pacientes.update');
        Route::get('pacientes/{paciente}', [PacientesController::class, 'show'])
            ->whereNumber('paciente')->name('pacientes.show');
        Route::post('pacientes/{paciente}/estado', [PacientesController::class, 'estado'])
            ->whereNumber('paciente')->middleware('throttle:30,1')->name('pacientes.estado');

        // V4 — Ficha clínica (dato N5: la API exige clinic.records.*).
        Route::get('pacientes/{paciente}/ficha', [FichaClinicaController::class, 'show'])
            ->whereNumber('paciente')->name('pacientes.ficha');
        Route::middleware('throttle:60,1')->group(function () {
            Route::post('pacientes/{paciente}/ficha/antecedentes', [FichaClinicaController::class, 'antecedentes'])->whereNumber('paciente')->name('pacientes.ficha.antecedentes');
            Route::post('pacientes/{paciente}/consultas', [FichaClinicaController::class, 'crearConsulta'])->whereNumber('paciente')->name('pacientes.consultas.store');
            Route::patch('consultas/{consulta}', [FichaClinicaController::class, 'editarConsulta'])->whereNumber('consulta')->name('consultas.update');
            Route::post('consultas/{consulta}/completar', [FichaClinicaController::class, 'completarConsulta'])->whereNumber('consulta')->name('consultas.completar');
            Route::post('consultas/{consulta}/anular', [FichaClinicaController::class, 'anularConsulta'])->whereNumber('consulta')->name('consultas.anular');
        });

        // V5 — Odontograma y V6 — Diagnósticos, planes y procedimientos (dato N5: clinic.records.*).
        Route::get('pacientes/{paciente}/odontograma', [OdontogramaController::class, 'show'])->whereNumber('paciente')->name('pacientes.odontograma');
        Route::get('pacientes/{paciente}/tratamientos', [TratamientosController::class, 'show'])->whereNumber('paciente')->name('pacientes.tratamientos');
        Route::get('pacientes/{paciente}/planes/{plan}/imprimir', [TratamientosController::class, 'imprimir'])
            ->whereNumber('paciente')->whereNumber('plan')->name('planes.imprimir');
        Route::middleware('throttle:60,1')->group(function () {
            Route::put('pacientes/{paciente}/odontograma/denticion', [OdontogramaController::class, 'denticion'])->whereNumber('paciente')->name('pacientes.odontograma.denticion');
            Route::post('pacientes/{paciente}/odontograma/hallazgos', [OdontogramaController::class, 'hallazgo'])->whereNumber('paciente')->name('pacientes.odontograma.hallazgos');
            Route::post('odontograma/registros/{registro}/corregir', [OdontogramaController::class, 'corregir'])->whereNumber('registro')->name('odontograma.corregir');

            Route::post('pacientes/{paciente}/diagnosticos', [TratamientosController::class, 'diagnostico'])->whereNumber('paciente')->name('pacientes.diagnosticos.store');
            Route::post('diagnosticos/{diagnostico}/estado', [TratamientosController::class, 'diagnosticoEstado'])->whereNumber('diagnostico')->name('diagnosticos.estado');
            Route::post('pacientes/{paciente}/planes', [TratamientosController::class, 'plan'])->whereNumber('paciente')->name('pacientes.planes.store');
            Route::patch('planes/{plan}', [TratamientosController::class, 'planUpdate'])->whereNumber('plan')->name('planes.update');
            Route::post('planes/{plan}/items', [TratamientosController::class, 'item'])->whereNumber('plan')->name('planes.items.store');
            Route::post('planes/{plan}/proponer', [TratamientosController::class, 'proponer'])->whereNumber('plan')->name('planes.proponer');
            Route::post('planes/{plan}/decision', [TratamientosController::class, 'decidir'])->whereNumber('plan')->name('planes.decidir');
            Route::post('planes/{plan}/cancelar', [TratamientosController::class, 'cancelarPlan'])->whereNumber('plan')->name('planes.cancelar');
            Route::post('plan-items/{item}/precio', [TratamientosController::class, 'precioItem'])->whereNumber('item')->name('plan-items.precio');
            Route::post('plan-items/{item}/estado', [TratamientosController::class, 'estadoItem'])->whereNumber('item')->name('plan-items.estado');
            Route::post('plan-items/{item}/completar', [TratamientosController::class, 'completarItem'])->whereNumber('item')->name('plan-items.completar');
            Route::post('plan-items/{item}/cancelar', [TratamientosController::class, 'cancelarItem'])->whereNumber('item')->name('plan-items.cancelar');
        });

        // Entradas de menú de Odontología: elegir paciente.
        Route::get('odontograma', [OdontologiaController::class, 'odontograma'])->name('odontograma');
        Route::get('periodontograma', [OdontologiaController::class, 'periodontograma'])->name('periodontograma');

        // Periodontograma: independiente del odontograma (la API exige clinic.periodontogram.*).
        Route::prefix('periodontograma')->name('periodontograma.')->whereNumber(['paciente', 'evaluacion'])->group(function () {
            Route::get('pacientes/{paciente}', [PeriodontogramaController::class, 'historial'])->name('historial');
            Route::get('pacientes/{paciente}/comparar', [PeriodontogramaController::class, 'comparar'])->name('comparar');
            Route::get('evaluaciones/{evaluacion}', [PeriodontogramaController::class, 'evaluacion'])->name('evaluacion');
            Route::get('evaluaciones/{evaluacion}/imprimir', [PeriodontogramaController::class, 'imprimir'])->name('imprimir');
            Route::middleware('throttle:60,1')->group(function () {
                Route::post('pacientes/{paciente}', [PeriodontogramaController::class, 'crear'])->name('crear');
                Route::put('evaluaciones/{evaluacion}', [PeriodontogramaController::class, 'guardar'])->name('guardar');
                Route::post('evaluaciones/{evaluacion}/finalizar', [PeriodontogramaController::class, 'finalizar'])->name('finalizar');
                Route::post('evaluaciones/{evaluacion}/anular', [PeriodontogramaController::class, 'anular'])->name('anular');
            });
        });

        // V2 — Profesionales.
        Route::get('profesionales', [ProfesionalesController::class, 'index'])->name('profesionales.index');
        Route::post('profesionales', [ProfesionalesController::class, 'store'])
            ->middleware('throttle:30,1')->name('profesionales.store');
        Route::patch('profesionales/{profesional}', [ProfesionalesController::class, 'update'])
            ->whereNumber('profesional')->middleware('throttle:30,1')->name('profesionales.update');
        Route::post('profesionales/{profesional}/estado', [ProfesionalesController::class, 'estado'])
            ->whereNumber('profesional')->middleware('throttle:30,1')->name('profesionales.estado');
        Route::get('profesionales/{profesional}/horario', [ProfesionalesController::class, 'horario'])
            ->whereNumber('profesional')->middleware('throttle:60,1')->name('profesionales.horario');
        Route::post('profesionales/{profesional}/horario', [ProfesionalesController::class, 'guardarHorario'])
            ->whereNumber('profesional')->middleware('throttle:30,1')->name('profesionales.horario.guardar');

        // Empleados de la clínica (vínculo laboral local con clinic_personas).
        Route::get('empleados', [EmpleadosController::class, 'index'])->name('empleados.index');
        Route::post('empleados', [EmpleadosController::class, 'store'])
            ->middleware('throttle:30,1')->name('empleados.store');
        Route::patch('empleados/{empleado}', [EmpleadosController::class, 'update'])
            ->whereNumber('empleado')->middleware('throttle:30,1')->name('empleados.update');
        Route::post('empleados/{empleado}/estado', [EmpleadosController::class, 'estado'])
            ->whereNumber('empleado')->middleware('throttle:30,1')->name('empleados.estado');

        // Catálogo efectivo y propio de procedimientos de la clínica (clinic.catalog.read/write).
        Route::get('procedimientos', [ProcedimientosController::class, 'index'])->name('procedimientos.index');
        Route::put('procedimientos/global/{procedimiento}', [ProcedimientosController::class, 'overrideGlobal'])
            ->whereNumber('procedimiento')->middleware('throttle:30,1')->name('procedimientos.override');
        Route::post('procedimientos', [ProcedimientosController::class, 'store'])
            ->middleware('throttle:30,1')->name('procedimientos.store');
        Route::patch('procedimientos/{clinicProcedure}', [ProcedimientosController::class, 'update'])
            ->whereNumber('clinicProcedure')->middleware('throttle:30,1')->name('procedimientos.update');
        Route::post('procedimientos/{clinicProcedure}/estado', [ProcedimientosController::class, 'estado'])
            ->whereNumber('clinicProcedure')->middleware('throttle:30,1')->name('procedimientos.estado');

        // V3 — Agenda.
        Route::get('agenda', [AgendaController::class, 'index'])->name('agenda.index');
        Route::get('agenda/pacientes', [AgendaController::class, 'pacientes'])
            ->middleware('throttle:60,1')->name('agenda.pacientes');
        Route::get('agenda/disponibilidad', [AgendaController::class, 'disponibilidad'])
            ->middleware('throttle:120,1')->name('agenda.disponibilidad');
        Route::post('agenda/configuracion', [AgendaController::class, 'configuracion'])
            ->middleware('throttle:20,1')->name('agenda.configuracion');
        Route::middleware('throttle:60,1')->group(function () {
            Route::post('agenda', [AgendaController::class, 'store'])->name('agenda.store');
            Route::post('agenda/{turno}/reprogramar', [AgendaController::class, 'reprogramar'])->whereNumber('turno')->name('agenda.reprogramar');
            Route::post('agenda/{turno}/confirmar', [AgendaController::class, 'confirmar'])->whereNumber('turno')->name('agenda.confirmar');
            Route::post('agenda/{turno}/cancelar', [AgendaController::class, 'cancelar'])->whereNumber('turno')->name('agenda.cancelar');
            Route::post('agenda/{turno}/asistio', [AgendaController::class, 'asistio'])->whereNumber('turno')->name('agenda.asistio');
            Route::post('agenda/{turno}/ausente', [AgendaController::class, 'ausente'])->whereNumber('turno')->name('agenda.ausente');
        });
    });

    // API interna para obtener menú según permisos (heredado)
    Route::get('/api/menu', [PermisosController::class, 'obtenerMenuParaRol'])
        ->middleware('legacy.admin')->name('api.menu');

    // --- GRUPO ADMIN (Gestión de Usuarios y Accesos) — heredado: solo `Administrador` ---
    Route::middleware('legacy.admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('roles', RolesController::class)->only(['index', 'store', 'update', 'destroy'])->names('roles');
        Route::resource('menu-grupo', GrupoMenuController::class)->only(['index', 'store', 'update', 'destroy'])->names('grupo-menu');
        Route::resource('menu', MenuController::class)->only(['index', 'store', 'update', 'destroy'])->names('menu');
        Route::resource('menuroles', MenuRolesController::class)->only(['index', 'store', 'update', 'destroy'])->names('menuroles');
        Route::resource('usuario', UsuarioController::class)->only(['index', 'store', 'update', 'destroy'])->names('usuario');
        Route::resource('personadocumento', PersonaDocumentoController::class)->only(['index', 'store', 'update', 'destroy'])->names('personadocumento');
    });

    // Persona general: disponible en toda instalación para el administrador de plataforma.
    // No se eliminan personas: sin ruta de borrado.
    Route::resource('admin/persona', PersonaController::class)->only(['index', 'store', 'update'])
        ->middleware('persona.admin')->names('admin.persona');

    // --- GRUPO PARAMETROS (Geografía y Documentos) — heredado: solo `Administrador` ---
    Route::middleware('legacy.admin')->prefix('parametros')->name('parametros.')->group(function () {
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
        Route::post('clinicas/{clinica}/estado', [ClinicaController::class, 'estado'])->whereNumber('clinica')->name('clinicas.estado');
        Route::post('clinicas/{clinica}/miembros/{miembro}/revocar', [ClinicaController::class, 'revocarMiembro'])
            ->whereNumber(['clinica', 'miembro'])->middleware('throttle:20,1')->name('clinicas.miembros.revocar');
        // Multirrol: agregar/quitar un rol sin crear otra cuenta ni otra membresía.
        Route::post('clinicas/{clinica}/miembros/{miembro}/roles', [ClinicaController::class, 'agregarRol'])
            ->whereNumber(['clinica', 'miembro'])->middleware('throttle:30,1')->name('clinicas.miembros.roles.agregar');
        Route::post('clinicas/{clinica}/miembros/{miembro}/roles/{rol}/quitar', [ClinicaController::class, 'quitarRol'])
            ->whereNumber(['clinica', 'miembro'])->where('rol', ClinicaController::ROLE_PATTERN)
            ->middleware('throttle:30,1')->name('clinicas.miembros.roles.quitar');
        // INV-1: invitaciones de la clínica (la API fija clínica y roles; audita).
        Route::post('clinicas/{clinica}/invitaciones', [ClinicaController::class, 'invitar'])
            ->whereNumber('clinica')->middleware('throttle:20,1')->name('clinicas.invitaciones.store');
        Route::post('clinicas/{clinica}/invitaciones/{invitacion}/reenviar', [ClinicaController::class, 'reenviarInvitacion'])
            ->whereNumber(['clinica', 'invitacion'])->middleware('throttle:20,1')->name('clinicas.invitaciones.reenviar');
        Route::post('clinicas/{clinica}/invitaciones/{invitacion}/revocar', [ClinicaController::class, 'revocarInvitacion'])
            ->whereNumber(['clinica', 'invitacion'])->middleware('throttle:20,1')->name('clinicas.invitaciones.revocar');

        // Roles de clínica y sus permisos (solo platform_admin; sin borrado).
        Route::get('roles', [PlataformaRolesController::class, 'index'])->name('roles.index');
        Route::post('roles', [PlataformaRolesController::class, 'store'])->middleware('throttle:20,1')->name('roles.store');
        Route::patch('roles/{rol}', [PlataformaRolesController::class, 'update'])
            ->whereNumber('rol')->middleware('throttle:30,1')->name('roles.update');

        // Catálogos clínicos globales (solo platform_admin; sin borrado físico).
        Route::get('catalogos/hallazgos', [CatalogosClinicosController::class, 'hallazgos'])->name('catalogos.hallazgos.index');
        Route::post('catalogos/hallazgos', [CatalogosClinicosController::class, 'storeHallazgo'])
            ->middleware('throttle:30,1')->name('catalogos.hallazgos.store');
        Route::patch('catalogos/hallazgos/{hallazgo}', [CatalogosClinicosController::class, 'updateHallazgo'])
            ->whereNumber('hallazgo')->middleware('throttle:30,1')->name('catalogos.hallazgos.update');
        Route::post('catalogos/hallazgos/{hallazgo}/estado', [CatalogosClinicosController::class, 'estadoHallazgo'])
            ->whereNumber('hallazgo')->middleware('throttle:30,1')->name('catalogos.hallazgos.estado');

        Route::get('catalogos/procedimientos', [CatalogosClinicosController::class, 'procedimientos'])->name('catalogos.procedimientos.index');
        Route::post('catalogos/procedimientos', [CatalogosClinicosController::class, 'storeProcedimiento'])
            ->middleware('throttle:30,1')->name('catalogos.procedimientos.store');
        Route::patch('catalogos/procedimientos/{procedimiento}', [CatalogosClinicosController::class, 'updateProcedimiento'])
            ->whereNumber('procedimiento')->middleware('throttle:30,1')->name('catalogos.procedimientos.update');
        Route::post('catalogos/procedimientos/{procedimiento}/estado', [CatalogosClinicosController::class, 'estadoProcedimiento'])
            ->whereNumber('procedimiento')->middleware('throttle:30,1')->name('catalogos.procedimientos.estado');
    });

// --- Aceptación de invitaciones (INV-2): pública; el token viaja en el fragmento y en los POST. ---
Route::get('/invitacion', [InvitacionController::class, 'create'])->name('invitacion');
Route::post('/invitacion/vista-previa', [InvitacionController::class, 'preview'])
    ->middleware('throttle:20,1')->name('invitacion.preview');
Route::post('/invitacion/aceptar', [InvitacionController::class, 'accept'])
    ->middleware('throttle:10,1')->name('invitacion.accept');

// --- Activación de cuenta (V1-2a): pública, el token viaja en el fragmento y en el POST. ---
Route::get('/activar-cuenta', [ActivarCuentaController::class, 'create'])->name('activar-cuenta');
Route::post('/activar-cuenta', [ActivarCuentaController::class, 'store'])
    ->middleware('throttle:10,1')->name('activar-cuenta.store');

// 3. Rutas de Autenticación (Login, Logout, Password Reset)
require __DIR__.'/auth.php';
