<?php

/*
|--------------------------------------------------------------------------
| Rutas web del portal UNEFA (Sistema de Asistencias y Carnetizacion)
|--------------------------------------------------------------------------
|
| Un unico dashboard parametrizado por rol y seccion (dashboard.index)
| reutiliza layout y componentes compartidos para todos los perfiles.
|
*/

use Illuminate\Support\Facades\Route;

// Raiz: redirige a la landing institucional.
Route::redirect('/', '/landing');

// Landing publica con las 5 secciones (inicio, doctrina, carreras, admisiones, servicios).
Route::get('/landing', function () {
    return view('landing.index');
})->name('landing');

// Acceso al portal.
Route::get('/login', function () {
    return view('auth.login');
})->name('login');

// Preinscripcion CINU (wizard de 3 pasos).
Route::get('/registro', function () {
    return view('auth.registro');
})->name('registro');

// Dashboard unificado por rol y seccion.
Route::get('/dashboard/{rol?}/{seccion?}', function (?string $rol = null, ?string $seccion = null) {
    $rol = request('rol', $rol ?? 'estudiante');
    $seccion = request('seccion', $seccion ?? 'inicio');

    return view('dashboard.index', compact('rol', 'seccion'));
})->whereIn('rol', ['estudiante', 'profesor', 'coordinador'])
  ->name('dashboard');

// Acciones de Coordinacion (TODO(backend): conectar con controladores reales).
Route::prefix('dashboard/coordinador')->name('coordinador.')->group(function () {
    Route::post('/periodos/estado', function () {
        abort(501, 'TODO(backend): actualizar academic_period.status');
    })->name('periodos.estado');

    Route::post('/secciones', function () {
        abort(501, 'TODO(backend): registrar section y teacher_subject');
    })->name('secciones.store');

    Route::post('/inscripciones/validar', function () {
        abort(501, 'TODO(backend): actualizar section_enrollment.validated_by_coordinator');
    })->name('inscripciones.validar');

    Route::post('/carnetizacion/revisar', function () {
        abort(501, 'TODO(backend): actualizar document_registration.status y observations');
    })->name('carnetizacion.revisar');

    Route::post('/carnetizacion/emitir-lote', function () {
        abort(501, 'TODO(backend): emitir credenciales en user_role');
    })->name('carnetizacion.emitir-lote');
});
