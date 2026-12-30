<?php

use App\Http\Controllers\CarnetController;
use App\Http\Controllers\CoordinatorController;
use App\Http\Controllers\DirectorController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing.index');
})->middleware('throttle:120,1')->name('landing');

Route::get('/carnet/scan/{token}', [CarnetController::class, 'scanPage'])
    ->middleware('throttle:30,1')
    ->name('carnet.scan.page');

Route::middleware('guest')->group(function () {
    Route::get('/login', function () {
        return view('auth.login');
    })->middleware('throttle:10,1')->name('login');

    Route::post('/login', LoginController::class)
        ->middleware('throttle:10,1')
        ->name('login.post');
});

Route::middleware(['auth', 'active.user', 'throttle:120,1'])->group(function () {
    Route::post('/logout', LogoutController::class)->name('logout');

    Route::post('/dashboard/switch-role', function (Request $request) {
        $requestedRole = (string) $request->input('role', '');
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $availableRoles = $user->roles()
            ->wherePivot('is_active', 1)
            ->pluck('role_name')
            ->map(fn ($r) => (string) $r)
            ->all();

        if (!in_array($requestedRole, $availableRoles, true)) {
            abort(403, 'Rol no permitido.');
        }

        $request->session()->put('active_role', $requestedRole);
        $request->session()->put('available_roles', $availableRoles);

        $normalized = strtolower(trim($requestedRole));

        // Si es coordinador, resolver su career_id y guardarlo en sesión + query string
        $careerQuery = '';
        if (in_array($normalized, ['academic coordinator', 'coordinator', 'coordinador'], true)) {
            $careerId = null;
            try {
                $careerId = \App\Models\Career::where('coordinator_id', $user->id)->value('id');
            } catch (\Throwable $e) {
                $careerId = null;
            }

            if (!$careerId && \Illuminate\Support\Facades\Schema::hasTable('career_coordinator')) {
                try {
                    $col = \Illuminate\Support\Facades\Schema::hasColumn('career_coordinator', 'coordinator_id')
                        ? 'coordinator_id'
                        : 'user_id';
                    $careerId = \Illuminate\Support\Facades\DB::table('career_coordinator')
                        ->where($col, $user->id)
                        ->value('career_id');
                } catch (\Throwable $e) {
                    $careerId = null;
                }
            }

            if ($careerId) {
                $request->session()->put('career_id', (int) $careerId);
                $careerQuery = '?career_id=' . urlencode($careerId);
            }
        }

        return match (true) {
            in_array($normalized, ['student', 'estudiante', 'alumno'], true)
                => redirect()->route('dashboard.estudiante'),
            in_array($normalized, ['teacher', 'professor', 'profesor', 'docente'], true)
                => redirect()->route('dashboard.profesor'),
            in_array($normalized, ['academic coordinator', 'coordinator', 'coordinador'], true)
                => redirect()->to(route('dashboard.coordinador') . $careerQuery),
            in_array($normalized, ['director', 'super administrator', 'super admin'], true)
                => redirect()->route('dashboard.director'),
            default => redirect()->route('dashboard'),
        };
    })->name('dashboard.switch-role');

    Route::get('/dashboard', function (Request $request) {
        $role = $request->query('rol');

        if ($role !== null && $role !== '') {
            $normalizedQuery = strtolower(trim((string) $role));

            return match (true) {
                in_array($normalizedQuery, ['director', 'super administrator', 'super admin'], true)
                    => redirect()->route('dashboard.director'),
                in_array($normalizedQuery, ['coordinador', 'coordinator', 'academic coordinator'], true)
                    => redirect()->route('dashboard.coordinador'),
                in_array($normalizedQuery, ['profesor', 'professor', 'teacher', 'docente'], true)
                    => redirect()->route('dashboard.profesor'),
                in_array($normalizedQuery, ['estudiante', 'student', 'alumno'], true)
                    => redirect()->route('dashboard.estudiante'),
                default => redirect()->route('dashboard.estudiante'),
            };
        }

        $activeRole = $request->session()->get('active_role');

        if ($activeRole !== null) {
            $normalized = strtolower(trim((string) $activeRole));

            return match (true) {
                in_array($normalized, ['student', 'estudiante', 'alumno'], true)
                    => redirect()->route('dashboard.estudiante'),
                in_array($normalized, ['teacher', 'professor', 'profesor', 'docente'], true)
                    => redirect()->route('dashboard.profesor'),
                in_array($normalized, ['academic coordinator', 'coordinator', 'coordinador'], true)
                    => redirect()->route('dashboard.coordinador'),
                in_array($normalized, ['director', 'super administrator', 'super admin'], true)
                    => redirect()->route('dashboard.director'),
                default => redirect()->route('dashboard.estudiante'),
            };
        }

        $primaryRole = $request->user()?->primaryActiveRoleName();
        $normalized = strtolower(trim((string) $primaryRole));

        return match (true) {
            in_array($normalized, ['student', 'estudiante', 'alumno'], true)
                => redirect()->route('dashboard.estudiante'),
            in_array($normalized, ['teacher', 'professor', 'profesor', 'docente'], true)
                => redirect()->route('dashboard.profesor'),
            in_array($normalized, ['academic coordinator', 'coordinator', 'coordinador'], true)
                => redirect()->route('dashboard.coordinador'),
            in_array($normalized, ['director', 'super administrator', 'super admin'], true)
                => redirect()->route('dashboard.director'),
            default => redirect()->route('dashboard.estudiante'),
        };
    })->name('dashboard');

    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        // ── Panel Docente ────────────────────────────────────────────
        Route::middleware(['role:Teacher,Professor,Docente,Super Administrator', 'enforce.role:teacher'])
            ->prefix('profesor')
            ->name('profesor')
            ->group(function () {
                Route::post('/sesiones', [TeacherController::class, 'storeSessionApi'])
                    ->name('.sesiones.store');

                Route::post('/sesiones/{sessionId}/cerrar', [TeacherController::class, 'closeSessionApi'])
                    ->whereNumber('sessionId')
                    ->name('.sesiones.cerrar');

                Route::get('/cursos', [TeacherController::class, 'coursesApi'])
                    ->name('.cursos');

                Route::post('/asistencia', [TeacherController::class, 'storeAttendanceApi'])
                    ->name('.asistencia.store');

                Route::post('/foto', [TeacherController::class, 'storeProfilePhoto'])
                    ->name('.foto.store');

                Route::get('/', [TeacherController::class, 'index'])
                    ->name('');

                Route::get('/{seccion}', [TeacherController::class, 'index'])
                    ->whereIn('seccion', ['inicio', 'sesion-activa', 'carga', 'actas'])
                    ->name('.seccion');
            });

        // ── Panel Coordinador ────────────────────────────────────────
        Route::middleware(['role:Academic Coordinator,Coordinator,Coordinador,Super Administrator', 'enforce.role:coordinator'])
            ->prefix('coordinador')
            ->name('coordinador')
            ->group(function () {
                Route::get('/courses', [CoordinatorController::class, 'coursesApi'])
                    ->name('.courses');

                Route::get('/periods', [CoordinatorController::class, 'periodsApi'])
                    ->name('.periods');

                Route::post('/periods', [CoordinatorController::class, 'storePeriodApi'])
                    ->name('.periods.store');

                Route::post('/periods/{periodId}/close', [CoordinatorController::class, 'closePeriodApi'])
                    ->whereNumber('periodId')
                    ->name('.periods.close');

                Route::get('/supervision', [CoordinatorController::class, 'supervisionApi'])
                    ->name('.supervision');

                Route::get('/dashboard-api', [CoordinatorController::class, 'dashboardApi'])
                    ->name('.dashboard.api');

                Route::post('/subjects', [CoordinatorController::class, 'storeSubjectApi'])
                    ->name('.subjects.store');

                Route::post('/sections', [CoordinatorController::class, 'storeSectionApi'])
                    ->name('.sections.store');

                Route::post('/sections/batch', [CoordinatorController::class, 'storeSessionBatchApi'])
                    ->name('.sections.batch');

                Route::patch('/sections/{sectionId}/classroom', [CoordinatorController::class, 'updateSectionClassroomApi'])
                    ->whereNumber('sectionId')
                    ->name('.sections.classroom');

                Route::patch('/sections/{sectionId}/teacher', [CoordinatorController::class, 'updateSectionTeacherApi'])
                    ->whereNumber('sectionId')
                    ->name('.sections.teacher');

                Route::delete('/sections/{sectionId}', [CoordinatorController::class, 'destroySectionApi'])
                    ->whereNumber('sectionId')
                    ->name('.sections.destroy');

                Route::delete('/sections/{sectionId}/schedule', [CoordinatorController::class, 'clearSectionScheduleApi'])
                    ->whereNumber('sectionId')
                    ->name('.sections.schedule.clear');

                Route::post('/teachers', [CoordinatorController::class, 'storeTeacherApi'])
                    ->name('.teachers.store');

                Route::patch('/teachers/{teacherId}/status', [CoordinatorController::class, 'toggleTeacherStatusApi'])
                    ->whereNumber('teacherId')
                    ->name('.teachers.status');

                Route::get('/teacher-candidates', [CoordinatorController::class, 'teacherCandidatesApi'])
                    ->name('.teachers.candidates');

                Route::post('/assign-user-as-teacher', [CoordinatorController::class, 'assignUserAsTeacherApi'])
                    ->name('.teachers.assign');

                Route::get('/teacher-attendances', [CoordinatorController::class, 'teacherAttendancesApi'])
                    ->name('.teacher.attendances');

                Route::post('/scan-professor-qr', [CoordinatorController::class, 'scanProfessorQr'])
                    ->name('.teacher.scan');

                Route::post('/profile-photo', [CoordinatorController::class, 'storeProfilePhoto'])
                    ->name('.profile.photo');

                Route::get('/', [CoordinatorController::class, 'index'])
                    ->name('');

                Route::get('/{seccion}', [CoordinatorController::class, 'index'])
                    ->whereIn('seccion', ['inicio', 'gestion-academica'])
                    ->name('.seccion');
            });

        // ── Panel Director ───────────────────────────────────────────
        Route::middleware(['role:Director,Super Administrator,Super Admin', 'enforce.role:director'])
            ->prefix('director')
            ->name('director')
            ->group(function () {
                Route::get('/', [DirectorController::class, 'index'])
                    ->name('');

                Route::get('/{seccion}', [DirectorController::class, 'index'])
                    ->whereIn('seccion', ['inicio', 'cuentas', 'carnet'])
                    ->name('.seccion');

                Route::post('/coordinadores', [DirectorController::class, 'assignCoordinator'])
                    ->name('.coordinadores.assign');
            });
    });

    // ── Panel Estudiante ─────────────────────────────────────────────
    Route::middleware(['role:Student,Estudiante,Alumno,Super Administrator', 'enforce.role:student'])
        ->prefix('dashboard/estudiante')
        ->name('dashboard.estudiante')
        ->group(function () {
            Route::get('/', [StudentController::class, 'index'])
                ->name('');

            Route::get('/{seccion}', [StudentController::class, 'index'])
                ->whereIn('seccion', ['inicio', 'asistencia', 'horario', 'seguridad'])
                ->name('.seccion');

            Route::post('/justificativos', [StudentController::class, 'storeJustification'])
                ->name('.justificativos.store');

            Route::get('/asistencia/seccion/{sectionId}', [StudentController::class, 'sectionAttendanceApi'])
                ->whereNumber('sectionId')
                ->name('.asistencia.seccion');
        });
});