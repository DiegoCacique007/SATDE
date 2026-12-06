<?php

use App\Http\Controllers\Admin\AlumnoCatalogoController;
use App\Http\Controllers\Admin\CargaDatosController;
use App\Http\Controllers\Admin\CarreraController;
use App\Http\Controllers\Admin\CorteController;
use App\Http\Controllers\Admin\ModeloIaController;
use App\Http\Controllers\Admin\PeriodoController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\AlertaController;
use App\Http\Controllers\AlumnoController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquidadController;
use App\Http\Controllers\IntervencionController;
use App\Http\Controllers\PlanIntervencionController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'inicio' : 'login'));

// --- Acceso ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'role'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/inicio', fn () => redirect(auth()->user()->rutaInicio()))->name('inicio');

    // --- Tutoría ---
    Route::get('/alumnos', [AlumnoController::class, 'index'])->name('alumnos.index');

    Route::get('/alumnos/{alumno}', [AlumnoController::class, 'show'])->name('alumnos.show');

    Route::post('/alumnos/{alumno}/plan', [PlanIntervencionController::class, 'store'])->name('planes.store');
    Route::put('/planes/{plan}', [PlanIntervencionController::class, 'update'])->name('planes.update');
    Route::patch('/planes/{plan}/decision', [PlanIntervencionController::class, 'decidir'])->name('planes.decidir');

    Route::get('/alertas', [AlertaController::class, 'index'])->name('alertas.index');
    Route::patch('/alertas/vistas', [AlertaController::class, 'marcarTodas'])->name('alertas.vistas');
    Route::get('/alertas/{alerta}/abrir', [AlertaController::class, 'abrir'])->name('alertas.abrir');
    Route::patch('/alertas/{alerta}/vista', [AlertaController::class, 'marcarVista'])->name('alertas.vista');

    Route::get('/intervenciones/nueva', [IntervencionController::class, 'create'])->name('intervenciones.create');
    Route::resource('intervenciones', IntervencionController::class)
        ->only(['index', 'store', 'update', 'destroy'])->parameters(['intervenciones' => 'intervencion']);

    // --- Coordinación ---
    Route::middleware('role:coordinador,admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/equidad', [EquidadController::class, 'index'])->name('equidad.index');
    });

    // --- Administración: un controlador y una vista por módulo ---
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('carreras', CarreraController::class)
            ->only(['index', 'store', 'update', 'destroy'])->parameters(['carreras' => 'carrera']);

        Route::resource('periodos', PeriodoController::class)
            ->only(['index', 'store', 'update', 'destroy'])->parameters(['periodos' => 'periodo']);
        Route::post('/periodos/{periodo}/cortes', [CorteController::class, 'store'])->name('cortes.store');
        Route::put('/cortes/{corte}', [CorteController::class, 'update'])->name('cortes.update');
        Route::delete('/cortes/{corte}', [CorteController::class, 'destroy'])->name('cortes.destroy');
        Route::patch('/cortes/{corte}/actual', [CorteController::class, 'actual'])->name('cortes.actual');


        Route::resource('usuarios', UsuarioController::class)
            ->only(['index', 'store', 'update', 'destroy'])->parameters(['usuarios' => 'usuario']);

        Route::resource('alumnos', AlumnoCatalogoController::class)
            ->only(['index', 'store', 'update', 'destroy'])->parameters(['alumnos' => 'alumno']);

        // Carga de datos y perfiles de importación
        Route::get('/carga-datos', [CargaDatosController::class, 'index'])->name('carga.index');
        Route::post('/carga-datos', [CargaDatosController::class, 'store'])->name('carga.store');
        Route::get('/carga-datos/plantilla', [CargaDatosController::class, 'plantilla'])->name('carga.plantilla');
        Route::post('/carga-datos/{importacion}/confirmar', [CargaDatosController::class, 'confirmar'])->name('carga.confirmar');
        Route::delete('/carga-datos/{importacion}', [CargaDatosController::class, 'cancelar'])->name('carga.cancelar');
        Route::post('/perfiles-importacion', [CargaDatosController::class, 'guardarPerfil'])->name('perfiles.store');
        Route::put('/perfiles-importacion/{perfil}', [CargaDatosController::class, 'actualizarPerfil'])->name('perfiles.update');
        Route::delete('/perfiles-importacion/{perfil}', [CargaDatosController::class, 'eliminarPerfil'])->name('perfiles.destroy');

        // Modelo de IA
        Route::get('/modelo', [ModeloIaController::class, 'index'])->name('modelo.index');
        Route::post('/modelo/registrar', [ModeloIaController::class, 'registrar'])->name('modelo.registrar');
        Route::patch('/modelo/{modelo}/activar', [ModeloIaController::class, 'activar'])->name('modelo.activar');
        Route::post('/modelo/ejecutar', [ModeloIaController::class, 'ejecutar'])->name('modelo.ejecutar');
    });
});
