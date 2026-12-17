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

Route::post('/login', function () {
    abort(501, 'TODO(backend): autenticar usuario, validar estado Approved y redirigir segun el rol de sesion en user_role');
})->name('login.submit');

// Preinscripcion CINU (solo flujo publico de estudiantes).
Route::get('/registro', function () {
    return view('auth.registro');
})->name('registro');

Route::post('/registro', function () {
    abort(501, 'TODO(backend): registrar aspirante en profile, user_account y user_role con role_id = 5 (Student)');
})->name('registro.submit');

// Dashboard unificado por rol y seccion.
// TODO(backend): resolver $rol y permisos exclusivamente desde la sesion autenticada y role_permission, no desde la URL.
Route::get('/dashboard/{rol?}/{seccion?}', function (?string $rol = null, ?string $seccion = null) {
    $rolesPermitidos = ['estudiante', 'profesor', 'coordinador', 'director', 'super-admin'];
    $rol = $rol ?? session('user_role');

    if (!is_string($rol) || !in_array($rol, $rolesPermitidos, true)) {
        return redirect()->route('login');
    }

    $seccion = request('seccion', $seccion ?? 'inicio');

    return view('dashboard.index', compact('rol', 'seccion'));
})->whereIn('rol', ['estudiante', 'profesor', 'coordinador', 'director', 'super-admin'])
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

// Acciones de Direccion (TODO(backend): conectar con controladores reales).
Route::prefix('dashboard/director')->name('director.')->group(function () {
    Route::post('/coordinadores/asignar', function () {
        abort(501, 'TODO(backend): validar security_pin_hash, actualizar career.coordinator_id y user_role (role_id = 3)');
    })->name('coordinadores.asignar');

    Route::post('/coordinadores/remover', function () {
        abort(501, 'TODO(backend): validar security_pin_hash, limpiar career.coordinator_id y desactivar user_role');
    })->name('coordinadores.remover');
});

// Acciones de Super Administrador (TODO(backend): conectar con controladores reales protegidos por permisos).
Route::prefix('dashboard/super-admin')->name('super-admin.')->group(function () {
    Route::post('/carreras', function () {
        abort(501, 'TODO(backend): registrar nueva carrera en career');
    })->name('carreras.store');

    Route::post('/carreras/actualizar', function () {
        abort(501, 'TODO(backend): actualizar career_code, career_name y coordinator_id en career');
    })->name('carreras.update');

    Route::post('/coordinadores/asignar', function () {
        abort(501, 'TODO(backend): asignar career.coordinator_id y activar user_role (role_id = 3)');
    })->name('coordinadores.asignar');

    Route::post('/seguridad/pin-reset', function () {
        abort(501, 'TODO(backend): actualizar security_pin_hash, pin_expires_at y pin_updated_at en user_account');
    })->name('seguridad.pin-reset');

    Route::post('/seguridad/codigo-generar', function () {
        abort(501, 'TODO(backend): generar registro en verification_code (2FA_Login o Pin_Reset)');
    })->name('seguridad.codigo-generar');

    Route::post('/seguridad/codigo-invalidar', function () {
        abort(501, 'TODO(backend): marcar verification_code.is_used = 1');
    })->name('seguridad.codigo-invalidar');

    Route::post('/respaldos/ejecutar', function () {
        abort(501, 'TODO(backend): permiso system.backup — generar respaldo real de attendance_credential_db');
    })->name('respaldos.ejecutar');

    Route::get('/respaldos/descargar/{archivo?}', function () {
        abort(501, 'TODO(backend): permiso system.backup — descargar archivo de respaldo real');
    })->name('respaldos.descargar');
});
