<?php

use App\Http\Controllers\CarnetController;
use App\Http\Controllers\CoordinatorController;
use App\Http\Controllers\DirectorController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas Públicas
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('landing.index');
})->name('landing');

/*
|--------------------------------------------------------------------------
| Escaneo externo de carnet (público, sin auth, devuelve HTML)
|--------------------------------------------------------------------------
*/

Route::get('/carnet/scan/{token}', [CarnetController::class, 'scanPage'])
    ->name('carnet.scan.page');

/*
|--------------------------------------------------------------------------
| Rutas de Invitados (solo si NO están autenticados)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    // Login
    Route::get('/login', function () {
        return view('auth.login');
    })->name('login');

    Route::post('/login', LoginController::class)->name('login.post');

    // Registro
    Route::get('/registro', function () {
        return view('auth.registro');
    })->name('registro');

    Route::post('/registro', RegisterController::class)->name('registro.post');
});

/*
|--------------------------------------------------------------------------
| Rutas Protegidas (requiere login + cuenta Approved)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active.user'])->group(function () {
    // Logout
    Route::post('/logout', LogoutController::class)->name('logout');

    /*
    |----------------------------------------------------------------------
    | Dashboards por rol
    |----------------------------------------------------------------------
    */
    Route::get('/dashboard', function (\Illuminate\Http\Request $request) {
        $role = $request->query('rol');
        return match ($role) {
            'director' => redirect()->route('dashboard.director'),
            'coordinador' => redirect()->route('dashboard.coordinador'),
            'profesor' => redirect()->route('dashboard.profesor'),
            'estudiante' => redirect()->route('dashboard.estudiante'),
            default => redirect()->route('dashboard.estudiante'),
        };
    })->name('dashboard');

    Route::prefix('dashboard')->name('dashboard.')->group(function () {

        // Docente / Profesor
        Route::middleware('role:Teacher,Super Administrator')
            ->get('/profesor', [TeacherController::class, 'index'])
            ->name('profesor');

        // Coordinador Académico
        Route::middleware('role:Academic Coordinator,Super Administrator')
            ->get('/coordinador', [CoordinatorController::class, 'index'])
            ->name('coordinador');

        // Director
        Route::middleware('role:Director,Super Administrator')
            ->group(function () {
                Route::get('/director', [DirectorController::class, 'index'])
                    ->name('director');

                Route::post('/director/coordinadores', [DirectorController::class, 'assignCoordinator'])
                    ->name('director.coordinadores.assign');
            });
    });

    // Estudiante (con prefijo propio)
    Route::middleware('role:Student,Super Administrator')
        ->prefix('dashboard/estudiante')
        ->name('dashboard.estudiante')
        ->group(function () {
            Route::get('/', [StudentController::class, 'index'])
                ->name('');

            Route::post('/justificativos', [StudentController::class, 'storeJustification'])
                ->name('.justificativos.store');
        });
});