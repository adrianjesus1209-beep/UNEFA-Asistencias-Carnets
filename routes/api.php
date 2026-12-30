<?php

use App\DAO\Contracts\CareerDAOInterface;
use App\Http\Controllers\SecurityQuestionController;
use App\Http\Controllers\CarnetController;
use App\Http\Controllers\CoordinatorController;
use App\Http\Controllers\DirectorController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\RecoveryController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentEnrollmentController;
use App\Http\Controllers\TeacherController;
use App\Services\Student\StudentDashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/v1/health', function () {
    $activePeriod = DB::table('academic_period')
        ->where('status', 'Active')
        ->orderByDesc('id')
        ->value('period_name');

    return response()->json([
        'ok'            => true,
        'message'       => 'API UNEFA accesible correctamente.',
        'active_period' => $activePeriod,
        'time'          => now()->toIso8601String(),
        'version'       => '1.0.0',
    ])
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache');
})->middleware('throttle:60,1')->name('api.health.public');

Route::get('/v1/academic-period/active', function () {
    $period = DB::table('academic_period')
        ->where('status', 'Active')
        ->orderByDesc('id')
        ->select(['id', 'period_name', 'start_date', 'end_date', 'status'])
        ->first();

    return response()->json([
        'ok'            => true,
        'period'        => $period,
        'active_period' => $period?->period_name,
    ])
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache');
})->middleware('throttle:60,1')->name('api.academic-period.active');

Route::get('/v1/careers', function (CareerDAOInterface $careerDAO) {
    $careers = $careerDAO->all()->map(fn ($career) => [
        'id'          => (int) $career->id,
        'career_code' => $career->career_code,
        'career_name' => $career->career_name,
    ])->values();

    return response()->json([
        'ok'      => true,
        'careers' => $careers,
    ]);
})->middleware('throttle:60,1')->name('api.careers.index');

Route::post('/v1/auth/register', RegisterController::class)
    ->middleware('throttle:5,1')
    ->name('api.auth.register');

Route::post('/v1/auth/login', LoginController::class)
    ->middleware('throttle:10,1')
    ->name('api.login');

// ============================================================
// LECTOR EXTERNO DE QR DEL CARNET (sin auth)
// El QR del carnet codifica esta URL, así la cámara del sistema
// (Cámara, Google Lens, etc.) la abre y devuelve los metadatos.
// ============================================================
Route::post('/v1/carnet/scan-info', [CarnetController::class, 'scanInfo'])
    ->middleware('throttle:30,1')
    ->name('api.carnet.scan_info');

Route::get('/v1/carnet/scan-info', [CarnetController::class, 'scanInfo'])
    ->middleware('throttle:30,1')
    ->name('api.carnet.scan_info.get');

Route::prefix('v1/auth/recovery')->middleware('throttle:5,1')->group(function () {
    Route::post('/check-cedula', [RecoveryController::class, 'checkCedula'])
        ->name('api.auth.recovery.check_cedula');

    Route::post('/verify-questions', [RecoveryController::class, 'verifySecurityQuestions'])
        ->name('api.auth.recovery.verify_questions');

    Route::post('/reset-password', [RecoveryController::class, 'resetPasswordWithQuestions'])
        ->name('api.auth.recovery.reset_password');

    Route::post('/director-code', [RecoveryController::class, 'recoverDirectorAccessCode'])
        ->name('api.auth.recovery.director_code');
});

Route::middleware(['auth:sanctum', 'active.user', 'throttle:60,1'])
    ->prefix('v1')
    ->group(function () {

        Route::get('/security-questions', [SecurityQuestionController::class, 'index'])
            ->name('api.security_questions.index');

        Route::post('/security-questions', [SecurityQuestionController::class, 'store'])
            ->name('api.security_questions.store');

        Route::post('/auth/logout', LogoutController::class)
            ->name('api.logout');

        Route::post('/auth/change-password', [PasswordController::class, 'update'])
            ->name('api.auth.change_password');

        Route::get('/me', function (Request $request, StudentDashboardService $studentService) {
            $user = $request->user()->fresh([
                'profile.career',
                'roles' => fn ($q) => $q
                    ->wherePivot('is_active', 1)
                    ->orderBy('user_role.created_at', 'asc'),
            ]);

            $payload = $user->toArray();

            if ($studentService->hasActiveStudentRole((int) $user->id)) {
                $mobileData = $studentService->getMobileMeData((int) $user->id);
                $payload = array_merge($payload, is_array($mobileData) ? $mobileData : []);
            }

            $payload['synced_at'] = now()->toIso8601String();

            return response()
                ->json([
                    'user' => $payload,
                ])
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->header('Pragma', 'no-cache');
        })->name('api.me');

        Route::get('/carnet', [CarnetController::class, 'show'])
            ->name('api.carnet.show');

        Route::get('/carnet/download', [CarnetController::class, 'download'])
            ->name('api.carnet.download');

        Route::get('/carnet/pages', [CarnetController::class, 'pages'])
            ->name('api.carnet.pages');

        Route::get('/carnet/pagues', [CarnetController::class, 'pages'])
            ->name('api.carnet.pagues');

        // ============================================================
        // RUTAS DEL ESTUDIANTE
        // ============================================================

        Route::post('/student/carnet-photo', [StudentController::class, 'storeCarnetPhoto'])
            ->name('api.student.carnet.photo');

        // ✅ CORREGIDO: devuelve JSON con el resumen de asistencias (no vista Blade)
        Route::get('/student/attendances', [StudentController::class, 'attendancesApi'])
            ->name('api.student.attendances');

        // ✅ CORREGIDO: historial de asistencia por sección (ahora con controller, no closure)
        Route::get('/student/sections/{sectionId}/attendance', [StudentController::class, 'sectionAttendanceApi'])
            ->whereNumber('sectionId')
            ->name('api.student.section.attendance');

        Route::get('/student/enrollment-offer', [StudentEnrollmentController::class, 'offer'])
            ->name('api.student.enrollment_offer');

        Route::post('/student/enrollments', [StudentEnrollmentController::class, 'store'])
            ->name('api.student.enrollments.store');

        // Ruta legacy: se mantiene para no romper frontends que la usen
        Route::get('/user', function (Request $request) {
            return response()
                ->json($request->user()->fresh(['profile.career', 'roles']))
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->header('Pragma', 'no-cache');
        })->name('api.user');

        // ============================================================
        // RUTAS DEL PROFESOR
        // ============================================================

        Route::get('/teacher/courses', [TeacherController::class, 'coursesApi'])
            ->name('api.teacher.courses');

        Route::post('/teacher/profile-photo', [TeacherController::class, 'storeProfilePhoto'])
            ->name('api.teacher.profile.photo');

        Route::post('/teacher/sessions', [TeacherController::class, 'storeSessionApi'])
            ->name('api.teacher.sessions.store');

        Route::post('/teacher/sessions/{sessionId}/close', [TeacherController::class, 'closeSessionApi'])
            ->whereNumber('sessionId')
            ->name('api.teacher.sessions.close');

        Route::post('/teacher/attendance', [TeacherController::class, 'storeAttendanceApi'])
            ->name('api.teacher.attendance.store');

        // ============================================================
        // RUTAS DEL COORDINADOR
        // ============================================================

        Route::get('/coordinator/dashboard', [CoordinatorController::class, 'dashboardApi'])
            ->name('api.coordinator.dashboard');

        Route::get('/coordinator/supervision', [CoordinatorController::class, 'supervisionApi'])
            ->name('api.coordinator.supervision');

        Route::get('/coordinator/periods', [CoordinatorController::class, 'periodsApi'])
            ->name('api.coordinator.periods.index');

        Route::post('/coordinator/periods', [CoordinatorController::class, 'storePeriodApi'])
            ->name('api.coordinator.periods.store');

        Route::post('/coordinator/periods/close', [CoordinatorController::class, 'closePeriodApi'])
            ->name('api.coordinator.periods.close.current');

        Route::post('/coordinator/periods/{periodId}/close', [CoordinatorController::class, 'closePeriodApi'])
            ->whereNumber('periodId')
            ->name('api.coordinator.periods.close');

        Route::get('/coordinator/academic-periods', [CoordinatorController::class, 'periodsApi'])
            ->name('api.coordinator.academic_periods.index');

        Route::post('/coordinator/academic-periods', [CoordinatorController::class, 'storePeriodApi'])
            ->name('api.coordinator.academic_periods.store');

        Route::post('/coordinator/academic-periods/close', [CoordinatorController::class, 'closePeriodApi'])
            ->name('api.coordinator.academic_periods.close.current');

        Route::post('/coordinator/academic-periods/{periodId}/close', [CoordinatorController::class, 'closePeriodApi'])
            ->whereNumber('periodId')
            ->name('api.coordinator.academic_periods.close');

        Route::get('/coordinator/courses', [CoordinatorController::class, 'coursesApi'])
            ->name('api.coordinator.courses');

        Route::get('/coordinator/schedule-availability', [CoordinatorController::class, 'scheduleAvailabilityApi'])
            ->name('api.coordinator.schedule.availability');

        Route::post('/coordinator/subjects', [CoordinatorController::class, 'storeSubjectApi'])
            ->name('api.coordinator.subjects.store');

        Route::post('/coordinator/sections', [CoordinatorController::class, 'storeSectionApi'])
            ->name('api.coordinator.sections.store');

        Route::post('/coordinator/sections/batch', [CoordinatorController::class, 'storeSessionBatchApi'])
            ->name('api.coordinator.sections.store_batch');

        Route::match(['put', 'patch'], '/coordinator/sections/{sectionId}/classroom', [CoordinatorController::class, 'updateSectionClassroomApi'])
            ->whereNumber('sectionId')
            ->name('api.coordinator.sections.classroom.update');

        Route::patch('/coordinator/sections/{sectionId}', [CoordinatorController::class, 'updateSectionClassroomApi'])
            ->whereNumber('sectionId')
            ->name('api.coordinator.sections.patch');

        Route::delete('/coordinator/sections/{sectionId}', [CoordinatorController::class, 'destroySectionApi'])
            ->whereNumber('sectionId')
            ->name('api.coordinator.sections.destroy');

        Route::post('/coordinator/sections/{sectionId}/delete', [CoordinatorController::class, 'destroySectionApi'])
            ->whereNumber('sectionId')
            ->name('api.coordinator.sections.delete');

        Route::delete('/coordinator/sections/{sectionId}/schedule', [CoordinatorController::class, 'clearSectionScheduleApi'])
            ->whereNumber('sectionId')
            ->name('api.coordinator.sections.schedule.clear');

        Route::post('/coordinator/sections/{sectionId}/schedule/clear', [CoordinatorController::class, 'clearSectionScheduleApi'])
            ->whereNumber('sectionId')
            ->name('api.coordinator.sections.schedule.clear.post');

        Route::post('/coordinator/sections/{sectionId}/teacher', [CoordinatorController::class, 'updateSectionTeacherApi'])
            ->whereNumber('sectionId')
            ->name('api.coordinator.sections.teacher.update');

        Route::get('/coordinator/teacher-candidates', [CoordinatorController::class, 'teacherCandidatesApi'])
            ->name('api.coordinator.teacher_candidates.index');

        Route::get('/coordinator/professor-candidates', [CoordinatorController::class, 'teacherCandidatesApi'])
            ->name('api.coordinator.professor_candidates.index');

        Route::post('/coordinator/teachers/assign', [CoordinatorController::class, 'assignUserAsTeacherApi'])
            ->name('api.coordinator.teachers.assign');

        Route::post('/coordinator/users/{userId}/assign-teacher', [CoordinatorController::class, 'assignUserAsTeacherApi'])
            ->whereNumber('userId')
            ->name('api.coordinator.users.assign_teacher');

        Route::post('/coordinator/teachers', [CoordinatorController::class, 'storeTeacherApi'])
            ->name('api.coordinator.teachers.store');

        Route::post('/coordinator/teachers/{teacherId}/status', [CoordinatorController::class, 'toggleTeacherStatusApi'])
            ->whereNumber('teacherId')
            ->name('api.coordinator.teachers.status');

        Route::post('/coordinator/profile-photo', [CoordinatorController::class, 'storeProfilePhoto'])
            ->name('api.coordinator.profile.photo');

        Route::post('/coordinator/scan-professor-qr', [CoordinatorController::class, 'scanProfessorQr'])
            ->name('api.coordinator.scan_professor_qr');

        Route::get('/coordinator/teacher-attendances', [CoordinatorController::class, 'teacherAttendancesApi'])
            ->name('api.coordinator.teacher_attendances.index');

        // ============================================================
        // RUTAS DEL DIRECTOR
        // ============================================================

        Route::get('/director/dashboard', [DirectorController::class, 'summary'])
            ->name('api.director.dashboard');

        Route::post('/director/carnet-photo', [DirectorController::class, 'storeCarnetPhoto'])
            ->name('api.director.carnet.photo');

        Route::post('/director/profile-photo', [DirectorController::class, 'storeProfilePhoto'])
            ->name('api.director.profile.photo');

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

        Route::post('/director/teachers/assign-coordinator', [DirectorController::class, 'assignTeacherAsCoordinatorApi'])
            ->name('api.director.teachers.assign_coordinator');

        Route::post('/director/careers', [DirectorController::class, 'storeCareer'])
            ->name('api.director.careers.store');

        Route::get('/ping', function (Request $request) {
            return response()->json([
                'ok'      => true,
                'message' => 'API UNEFA autenticada correctamente.',
                'user_id' => $request->user()->id,
                'role'    => $request->user()->roles()
                    ->wherePivot('is_active', 1)
                    ->orderBy('user_role.created_at', 'asc')
                    ->value('role_name'),
                'time'    => now()->toIso8601String(),
            ]);
        })->name('api.ping');
    });