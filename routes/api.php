<?php

use App\Http\Controllers\DirectorController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\StudentAttendanceController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Services\Student\StudentDashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/v1/health', function () {
    return response()->json([
        'ok'      => true,
        'message' => 'API UNEFA accesible correctamente.',
        'time'    => now()->toIso8601String(),
        'version' => '1.0.0',
    ]);
})->name('api.health.public');

Route::post('/v1/auth/login', LoginController::class)
    ->name('api.login');

Route::middleware(['auth:sanctum', 'active.user'])
    ->prefix('v1')
    ->group(function () {

        Route::post('/auth/logout', LogoutController::class)
            ->name('api.logout');

        Route::post('/auth/change-password', [PasswordController::class, 'update'])
            ->name('api.auth.change_password');

        Route::get('/me', function (Request $request, StudentDashboardService $studentService) {
            $user = $request->user()->load([
                'profile.career',
                'roles' => fn ($q) => $q->wherePivot('is_active', 1),
            ]);

            $payload = $user->toArray();

            if ($studentService->hasActiveStudentRole((int) $user->id)) {
                $mobileData = $studentService->getMobileMeData((int) $user->id);
                $payload = array_merge($payload, $mobileData);
            }

            return response()->json([
                'user' => $payload,
            ]);
        })->name('api.me');

        Route::post('/student/carnet-photo', [StudentController::class, 'storeCarnetPhoto'])
            ->name('api.student.carnet.photo');

        Route::get('/student/attendances', [StudentAttendanceController::class, 'index'])
            ->name('api.student.attendances');

        Route::get('/user', function (Request $request) {
            return $request->user();
        })->name('api.user');

        Route::get('/student/sections/{sectionId}/attendance', function (Request $request, int $sectionId, StudentDashboardService $studentService) {
            $user = $request->user();
            $history = $studentService->getSubjectAttendanceHistory((int) $user->id, $sectionId);

            return response()->json([
                'history' => $history,
            ]);
        })->name('api.student.section.attendance');

        // Datos reales del dashboard y actas del docente con totales de la materia
        Route::get('/teacher/courses', [TeacherController::class, 'coursesApi'])
            ->name('api.teacher.courses');

        // Registro inmediato de asistencia en clase (QR o Manual) por student_id o qr_code
        Route::post('/teacher/attendance', [TeacherController::class, 'storeAttendanceApi'])
            ->name('api.teacher.attendance.store');

        Route::get('/director/dashboard', [DirectorController::class, 'summary'])
            ->name('api.director.dashboard');

        Route::get('/director/audit-logs', [DirectorController::class, 'auditLogs'])
            ->name('api.director.audit_logs');

        Route::post('/director/coordinators', [DirectorController::class, 'storeCoordinator'])
            ->name('api.director.coordinators.store');

        Route::post('/director/coordinators/{id}/deactivate', [DirectorController::class, 'deactivateCoordinator'])
            ->whereNumber('id')
            ->name('api.director.coordinators.deactivate');

        Route::post('/director/coordinators/{id}/activate', [DirectorController::class, 'activateCoordinator'])
            ->whereNumber('id')
            ->name('api.director.coordinators.activate');

        Route::post('/director/careers/assign-coordinator', [DirectorController::class, 'assignCoordinatorApi'])
            ->name('api.director.careers.assign_coordinator');

        Route::post('/director/careers', [DirectorController::class, 'storeCareer'])
            ->name('api.director.careers.store');

        Route::get('/ping', function (Request $request) {
            return response()->json([
                'ok'      => true,
                'message' => 'API UNEFA autenticada correctamente.',
                'user_id' => $request->user()->id,
                'role'    => $request->user()->roles()
                    ->wherePivot('is_active', 1)
                    ->value('role_name'),
                'time'    => now()->toIso8601String(),
            ]);
        })->name('api.ping');
    });