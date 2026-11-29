<?php

use App\Http\Controllers\LoginController;
use App\Http\Controllers\LogoutController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 — Autenticación móvil (Sanctum)
|--------------------------------------------------------------------------
|
| La app móvil envía credenciales a POST /api/v1/auth/login y recibe
| un token Bearer. Luego lo envía en el header Authorization en cada
| petición protegida.
|
*/

// Login móvil (emite token Bearer Sanctum)
Route::post('/v1/auth/login', LoginController::class)
    ->name('api.login');

/*
|--------------------------------------------------------------------------
| Rutas protegidas por Sanctum
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'active.user'])
    ->prefix('v1')
    ->group(function () {

        // Logout (revoca token actual)
        Route::post('/auth/logout', LogoutController::class)
            ->name('api.logout');

        // Perfil del usuario autenticado (con profile + career + roles activos)
        Route::get('/me', function (Request $request) {
            $user = $request->user()->load([
                'profile.career',
                'roles' => fn ($q) => $q->wherePivot('is_active', 1),
            ]);

            return response()->json([
                'user' => $user,
            ]);
        })->name('api.me');

        // Datos crudos del usuario
        Route::get('/user', function (Request $request) {
            return $request->user();
        })->name('api.user');

        // Ejemplo: endpoint de prueba para verificar que Sanctum funciona
        Route::get('/ping', function () {
            return response()->json([
                'ok'      => true,
                'message' => 'API UNEFA autenticada correctamente.',
                'time'    => now()->toIso8601String(),
            ]);
        })->name('api.ping');
    });