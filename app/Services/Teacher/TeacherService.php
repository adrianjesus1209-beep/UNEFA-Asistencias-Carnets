<?php

namespace App\Services\Teacher;

use App\DAO\Contracts\AcademicPeriodDAOInterface;
use App\DAO\Contracts\AttendanceDAOInterface;
use App\DAO\Contracts\AuditLogDAOInterface;
use App\DAO\Contracts\ClassSessionDAOInterface;
use App\DAO\Contracts\SectionDAOInterface;
use App\DAO\Contracts\UserAccountDAOInterface;
use App\Support\TeacherMessages;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TeacherService
{
    private const DAY_LABELS = [
        'Monday'    => 'Lun',
        'Tuesday'   => 'Mar',
        'Wednesday' => 'Mié',
        'Thursday'  => 'Jue',
        'Friday'    => 'Vie',
        'Saturday'  => 'Sáb',
        'Sunday'    => 'Dom',
    ];

    public function __construct(
        private readonly UserAccountDAOInterface $userDAO,
        private readonly AcademicPeriodDAOInterface $periodDAO,
        private readonly SectionDAOInterface $sectionDAO,
        private readonly ClassSessionDAOInterface $sessionDAO,
        private readonly AttendanceDAOInterface $attendanceDAO,
        private readonly AuditLogDAOInterface $auditLogDAO,
    ) {}

    /**
     * Datos del dashboard docente (para la vista Blade).
     */
    public function getDashboardData(int $teacherId, string $ip): array
    {
        $period = $this->periodDAO->active();

        if ($period === null) {
            throw ValidationException::withMessages([
                'period' => \App\Support\AuthMessages::noActivePeriod(),
            ]);
        }

        $sections = $this->sectionDAO->activeSectionsByTeacher($teacherId, (int) $period->id);
        $schedulesBySection = $this->loadSchedulesBySectionIds($sections->pluck('id')->all());

        $sectionCards = $sections->map(function ($section) use ($schedulesBySection) {
            $sectionId = (int) $section->id;
            $stats = $this->attendanceDAO->statisticsBySection($sectionId);
            $rate = (float) ($stats['attendance_rate'] ?? 0);
            $slots = $schedulesBySection->get($sectionId, collect());

            return [
                'id'          => $sectionId,
                'nombre'      => $section->section_name,
                'seccion'     => $section->section_name,
                'materia'     => $section->subject?->subject_name ?? 'Materia',
                'codigo'      => $section->subject?->subject_code ?? 'N/A',
                'aula'        => $this->resolveClassroom($section, $slots),
                'horario'     => $this->formatSchedule($section, $slots),
                'estudiantes' => (int) ($stats['students'] ?? 0),
                'rate_raw'    => $rate,
                'asistencia'  => number_format($rate, 1) . '%',
            ];
        });

        $totalSections = $sectionCards->count();
        $totalStudents = (int) $sectionCards->sum('estudiantes');
        $globalRate = $totalSections > 0
            ? number_format((float) $sectionCards->avg('rate_raw'), 1) . '%'
            : '0.0%';

        $totalSessions = $this->sessionDAO->countSessionsByTeacher($teacherId, (int) $period->id);
        $user = $this->userDAO->findById($teacherId);
        $profile = $user?->profile;

        $bannerData = [
            'nombre'       => \App\Support\Sanitizer::clean($profile?->getFullNameAttribute() ?? $user?->username) ?? 'Docente',
            'cedula'       => strtoupper((string) ($profile?->id_type ?? 'V')) . '-' . (\App\Support\Sanitizer::cedula((string) ($profile?->id_number ?? '')) ?? '00000000'),
            'departamento' => \App\Support\Sanitizer::clean((string) ($profile?->job_title ?? 'Dpto. Académico')) ?? 'Dpto. Académico',
            'subtitulo'    => 'Dedicación Exclusiva',
            'matricula'    => 'DOC-UNEFA-' . str_pad((string) $teacherId, 4, '0', STR_PAD_LEFT),
        ];

        $this->auditLogDAO->log(
            $teacherId,
            'teacher.dashboard.view',
            'Consulta panel docente',
            $ip
        );

        return [
            'bannerData'    => $bannerData,
            'sectionCards'  => $sectionCards,
            'totalSections' => $totalSections,
            'totalStudents' => $totalStudents,
            'globalRate'    => $globalRate,
            'totalSessions' => $totalSessions,
            'period'        => $period,
        ];
    }

    /**
     * Cursos del docente con estudiantes, sesiones e historial.
     */
    public function getCoursesForTeacher(int $teacherId): array
    {
        $period = DB::table('academic_period')
            ->where('status', 'Active')
            ->orderByDesc('id')
            ->first();

        if ($period === null) {
            return ['courses' => [], 'total_sessions' => 0];
        }

        $hasDayCol   = Schema::hasColumn('section', 'day_of_week');
        $hasStartCol = Schema::hasColumn('section', 'start_time');
        $hasEndCol   = Schema::hasColumn('section', 'end_time');

        $selectCols = [
            's.id',
            's.section_name',
            's.classroom',
            'sub.subject_code',
            'sub.subject_name',
        ];
        if ($hasDayCol) {
            $selectCols[] = 's.day_of_week';
        }
        if ($hasStartCol) {
            $selectCols[] = 's.start_time';
        }
        if ($hasEndCol) {
            $selectCols[] = 's.end_time';
        }

        $sections = DB::table('section as s')
            ->join('subject as sub', 'sub.id', '=', 's.subject_id')
            ->where('s.teacher_id', $teacherId)
            ->where('s.period_id', $period->id)
            ->where('s.status', 'Active')
            ->select($selectCols)
            ->orderBy('s.id')
            ->get();

        $sectionIds = $sections->pluck('id')->all();
        $schedulesBySection = $this->loadSchedulesBySectionIds($sectionIds);

        $totalSessions = empty($sectionIds)
            ? 0
            : (int) DB::table('class_session')
                ->where('period_id', $period->id)
                ->whereIn('section_id', $sectionIds)
                ->count();

        $courses = $sections->map(function ($sec) use ($period, $schedulesBySection) {
            $sectionId = (int) $sec->id;
            $slots = $schedulesBySection->get($sectionId, collect());

            $enrolledStudents = DB::table('section_enrollment as se')
                ->join('user_account as ua', 'ua.id', '=', 'se.student_id')
                ->join('profile as p', 'p.id', '=', 'ua.profile_id')
                ->where('se.section_id', $sec->id)
                ->where('se.period_id', $period->id)
                ->whereIn('se.status', ['Enrolled', 'Pending', 'Approved'])
                ->select(
                    'ua.id as student_id',
                    'ua.qr_token',
                    'p.id_type',
                    'p.id_number',
                    'p.first_name',
                    'p.middle_name',
                    'p.last_name',
                    'p.second_last_name'
                )
                ->orderBy('p.last_name')
                ->orderBy('p.first_name')
                ->get();

            $sessions = DB::table('class_session')
                ->where('section_id', $sec->id)
                ->where('period_id', $period->id)
                ->orderBy('session_date')
                ->orderBy('id')
                ->get();

            $activeSession = $sessions->where('status', 'Open')->last() ?? $sessions->last();
            $sessionIds = $sessions->pluck('id')->all();

            $hasAttIdCol    = Schema::hasColumn('attendance', 'id');
            $hasAttRegByCol = Schema::hasColumn('attendance', 'registered_by_id');
            $hasAttDateCol  = Schema::hasColumn('attendance', 'attendance_date');
            $hasAttDayCol   = Schema::hasColumn('attendance', 'day_of_week');

            $attCols = [
                'session_id',
                'student_id',
                'attendance_status',
                'registration_method',
                'observation',
                'recorded_at',
            ];
            if ($hasAttIdCol) {
                $attCols[] = 'id';
            }
            if ($hasAttRegByCol) {
                $attCols[] = 'registered_by_id';
            }
            if ($hasAttDateCol) {
                $attCols[] = 'attendance_date';
            }
            if ($hasAttDayCol) {
                $attCols[] = 'day_of_week';
            }

            $attendanceRows = empty($sessionIds)
                ? collect()
                : DB::table('attendance')
                    ->whereIn('session_id', $sessionIds)
                    ->select($attCols)
                    ->orderByDesc('recorded_at')
                    ->orderByDesc('id')
                    ->get();

            $totalPresentCourse = 0;
            $totalLateCourse = 0;
            $totalExcusedCourse = 0;
            $totalAbsentCourse = 0;

            $studentsPayload = $enrolledStudents->map(function ($st) use (
                $sessions,
                $activeSession,
                $attendanceRows,
                $hasAttIdCol,
                $hasAttRegByCol,
                $hasAttDateCol,
                $hasAttDayCol,
                &$totalPresentCourse,
                &$totalLateCourse,
                &$totalExcusedCourse,
                &$totalAbsentCourse
            ) {
                $stRecords = $attendanceRows->where('student_id', $st->student_id);

                $history = $sessions->sortByDesc('session_date')->sortByDesc('id')->map(function ($ses) use (
                    $st,
                    $stRecords,
                    $hasAttIdCol,
                    $hasAttRegByCol,
                    $hasAttDateCol,
                    $hasAttDayCol
                ) {
                    $rec = $stRecords->firstWhere('session_id', $ses->id);
                    $status = $rec->attendance_status ?? 'Absent';
                    $attDate = $hasAttDateCol ? ($rec->attendance_date ?? null) : null;

                    return [
                        'id'                  => $hasAttIdCol ? ($rec->id ?? null) : null,
                        'session_id'          => (int) $ses->id,
                        'student_id'          => (int) $st->student_id,
                        'attendance_date'     => $attDate,
                        'registered_by_id'    => $hasAttRegByCol ? ($rec->registered_by_id ?? null) : null,
                        'week_number'         => $ses->week_number !== null ? (int) $ses->week_number : null,
                        'session_date'        => (string) (!empty($attDate) ? $attDate : $ses->session_date),
                        'day_of_week'         => $hasAttDayCol ? ($rec->day_of_week ?? null) : null,
                        'session_status'      => (string) $ses->status,
                        'attendance_status'   => (string) $status,
                        'registration_method' => $rec->registration_method ?? null,
                        'observation'         => $rec->observation ?? null,
                        'recorded_at'         => $rec && $rec->recorded_at
                            ? Carbon::parse($rec->recorded_at)->toIso8601String()
                            : null,
                    ];
                })->values()->all();

                $presentCount = collect($history)->where('attendance_status', 'Present')->count();
                $lateCount = collect($history)->where('attendance_status', 'Late')->count();
                $excusedCount = collect($history)->where('attendance_status', 'Excused')->count();
                $absentCount = collect($history)->where('attendance_status', 'Absent')->count();

                $totalPresentCourse += $presentCount;
                $totalLateCourse += $lateCount;
                $totalExcusedCourse += $excusedCount;
                $totalAbsentCourse += $absentCount;

                $latestRecord = $activeSession
                    ? collect($history)->firstWhere('session_id', $activeSession->id)
                    : null;

                $mostRecentRecorded = $stRecords->first();
                $rawStatus = $latestRecord['attendance_status']
                    ?? ($mostRecentRecorded->attendance_status ?? 'Absent');

                $recordedAtIso = $latestRecord['recorded_at']
                    ?? ($mostRecentRecorded && $mostRecentRecorded->recorded_at
                        ? Carbon::parse($mostRecentRecorded->recorded_at)->toIso8601String()
                        : null);

                $fullName = trim(implode(' ', array_filter([
                    $st->first_name,
                    $st->middle_name,
                    $st->last_name,
                    $st->second_last_name,
                ])));

                return [
                    'id'                  => (int) $st->student_id,
                    'qr_token'            => (string) ($st->qr_token ?? ''),
                    'name'                => $fullName !== '' ? $fullName : 'Estudiante',
                    'cedula'              => strtoupper((string) ($st->id_type ?? 'V')) . '-' . (string) ($st->id_number ?? ''),
                    'status'              => in_array($rawStatus, ['Present', 'Late', 'Excused'], true)
                        ? 'asistente'
                        : 'inasistente',
                    'attendance_status'   => (string) $rawStatus,
                    'registration_method' => $latestRecord['registration_method']
                        ?? ($mostRecentRecorded->registration_method ?? null),
                    'observation'         => $latestRecord['observation']
                        ?? ($mostRecentRecorded->observation ?? null),
                    'recorded_at'         => $recordedAtIso,
                    'present_count'       => (int) $presentCount,
                    'late_count'          => (int) $lateCount,
                    'excused_count'       => (int) $excusedCount,
                    'absent_count'        => (int) $absentCount,
                    'total_sessions'      => $sessions->count(),
                    'history'             => $history,
                ];
            })->values()->all();

            $totalRecords = $totalPresentCourse + $totalLateCourse + $totalExcusedCourse + $totalAbsentCourse;
            $attendedRecords = $totalPresentCourse + $totalLateCourse + $totalExcusedCourse;
            $attendanceRate = $totalRecords > 0
                ? round(($attendedRecords / $totalRecords) * 100, 1)
                : 0.0;

            return [
                'id'              => $sectionId,
                'section'         => (string) $sec->section_name,
                'name'            => (string) $sec->subject_name,
                'subject_code'    => (string) $sec->subject_code,
                'room'            => $this->resolveClassroom($sec, $slots),
                'schedule'        => $this->formatSchedule($sec, $slots),
                'schedule_slots'  => $slots->values()->all(),
                'sessions_count'  => $sessions->count(),
                'open_session_id' => $activeSession ? (int) $activeSession->id : null,
                'students_count'  => count($studentsPayload),
                'total_present'   => (int) $totalPresentCourse,
                'total_late'      => (int) $totalLateCourse,
                'total_excused'   => (int) $totalExcusedCourse,
                'total_absent'    => (int) $totalAbsentCourse,
                'attendance_rate' => $attendanceRate,
                'students'        => $studentsPayload,
            ];
        })->values()->all();

        return [
            'courses'        => $courses,
            'total_sessions' => $totalSessions,
        ];
    }

    /**
     * Crea o actualiza una sesión de clase para la sección y fecha dadas.
     *
     * @return array{id:int, session_date:string, week_number:?int, status:string}
     * @throws ValidationException si no hay período activo o la sección no pertenece al docente
     */
    public function storeOrUpdateSession(int $teacherId, int $sectionId, string $sessionDate, ?int $weekNumber): array
    {
        $period = DB::table('academic_period')
            ->where('status', 'Active')
            ->orderByDesc('id')
            ->first();

        if ($period === null) {
            throw ValidationException::withMessages([
                'period' => 'No hay período académico activo.',
            ]);
        }

        $section = DB::table('section')
            ->where('id', $sectionId)
            ->where('teacher_id', $teacherId)
            ->where('period_id', $period->id)
            ->first();

        if ($section === null) {
            throw ValidationException::withMessages([
                'section_id' => TeacherMessages::sessionNotFound(),
            ]);
        }

        $session = DB::table('class_session')
            ->where('section_id', $section->id)
            ->where('period_id', $period->id)
            ->where('session_date', $sessionDate)
            ->orderByDesc('id')
            ->first();

        if ($session === null) {
            $slots = $this->loadSchedulesBySectionIds([(int) $section->id])->get((int) $section->id, collect());
            $firstSlot = $slots->first();

            $newId = DB::table('class_session')->insertGetId([
                'section_id'        => $section->id,
                'period_id'         => $period->id,
                'opened_by_id'      => $teacherId,
                'session_date'      => $sessionDate,
                'start_time'        => $section->start_time ?? ($firstSlot['start_time'] ?? '07:00:00'),
                'end_time'          => $section->end_time ?? ($firstSlot['end_time'] ?? '08:30:00'),
                'tolerance_minutes' => $section->tolerance_minutes ?? 15,
                'session_type'      => 'Regular',
                'week_number'       => $weekNumber,
                'status'            => 'Open',
                'created_at'        => now(),
            ]);
            $session = DB::table('class_session')->where('id', $newId)->first();
        } elseif ($weekNumber !== null && (int) ($session->week_number ?? 0) !== $weekNumber) {
            DB::table('class_session')
                ->where('id', $session->id)
                ->update(['week_number' => $weekNumber]);
            $session = DB::table('class_session')->where('id', $session->id)->first();
        }

        return [
            'id'           => (int) $session->id,
            'session_date' => (string) $session->session_date,
            'week_number'  => $session->week_number !== null ? (int) $session->week_number : null,
            'status'       => (string) ($session->status ?? 'Open'),
        ];
    }

    /**
     * Cierra una sesión de clase (cambia status a 'Closed').
     * Solo puede hacerlo el docente que la abrió (opened_by_id).
     *
     * @throws ValidationException si la sesión no existe, no pertenece al docente, o ya estaba cerrada
     */
    public function closeSession(int $teacherId, int $sessionId, ?string $observation, string $ip): array
    {
        $session = DB::table('class_session')->where('id', $sessionId)->first();

        if ($session === null) {
            throw ValidationException::withMessages([
                'session_id' => TeacherMessages::sessionCloseNotFound(),
            ]);
        }

        if ((int) ($session->opened_by_id ?? 0) !== $teacherId) {
            throw ValidationException::withMessages([
                'session_id' => TeacherMessages::sessionCloseForbidden(),
            ]);
        }

        if (strtolower((string) ($session->status ?? '')) === 'closed') {
            throw ValidationException::withMessages([
                'session_id' => TeacherMessages::sessionAlreadyClosed(),
            ]);
        }

        $payload = ['status' => 'Closed'];
        if (Schema::hasColumn('class_session', 'closed_at')) {
            $payload['closed_at'] = now();
        }
        if ($observation !== null && Schema::hasColumn('class_session', 'close_observation')) {
            $payload['close_observation'] = $observation;
        }

        DB::table('class_session')
            ->where('id', $sessionId)
            ->update($payload);

        $this->auditLogDAO->log(
            $teacherId,
            'teacher.session.close',
            'Cierre de sesión de clase ID ' . $sessionId . ' | Sección ID ' . (int) $session->section_id,
            $ip
        );

        return [
            'session_id'   => (int) $session->id,
            'section_id'   => (int) $session->section_id,
            'session_date' => (string) $session->session_date,
            'status'       => 'Closed',
        ];
    }

    /**
     * Guarda la foto de perfil del docente.
     *
     * @throws ValidationException si falla el almacenamiento
     */
    public function storeProfilePhoto(int $teacherId, $file, string $ip): array
    {
        $user = $this->userDAO->findById($teacherId);
        $profile = $user?->profile;

        $oldPath = $profile?->profile_picture ?? ($user->photo_path ?? null);
        if (is_string($oldPath) && $oldPath !== '' && !str_starts_with($oldPath, 'http')) {
            $normalizedOld = ltrim(preg_replace('#^/?storage/#', '', $oldPath), '/');
            if ($normalizedOld !== '' && Storage::disk('public')->exists($normalizedOld)) {
                Storage::disk('public')->delete($normalizedOld);
            }
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $fileName = 'teacher-' . $teacherId . '-' . time() . '.' . $extension;
        $storedPath = $file->storeAs('carnets', $fileName, 'public');

        if ($storedPath === false) {
            throw ValidationException::withMessages([
                'photo' => TeacherMessages::profilePhotoStoreFailed(),
            ]);
        }

        if ($profile !== null) {
            $profile->forceFill([
                'profile_picture' => $storedPath,
            ])->save();
        } elseif (!empty($user->profile_id)) {
            DB::table('profile')
                ->where('id', $user->profile_id)
                ->update(['profile_picture' => $storedPath]);
        }

        if (Schema::hasColumn('user_account', 'photo_path')) {
            DB::table('user_account')
                ->where('id', $teacherId)
                ->update(['photo_path' => $storedPath]);
        }

        $this->auditLogDAO->log(
            $teacherId,
            'teacher.profile.photo.update',
            'Actualización de foto de perfil docente en carnets',
            $ip
        );

        return [
            'photo_path' => $storedPath,
            'photo_url'  => asset('storage/' . ltrim($storedPath, '/')),
        ];
    }

    /**
     * Guarda la asistencia de un estudiante (por QR o manual).
     *
     * @throws ValidationException si no hay período activo, sección inválida, estudiante no identificado, etc.
     */
    public function storeAttendance(
        int $teacherId,
        array $data,
        string $ip
    ): array {
        $period = DB::table('academic_period')
            ->where('status', 'Active')
            ->orderByDesc('id')
            ->first();

        if ($period === null) {
            throw ValidationException::withMessages([
                'period' => 'No hay período académico activo.',
            ]);
        }

        $section = DB::table('section')
            ->where('id', $data['section_id'])
            ->where('teacher_id', $teacherId)
            ->where('period_id', $period->id)
            ->first();

        if ($section === null) {
            throw ValidationException::withMessages([
                'section_id' => TeacherMessages::sessionNotFound(),
            ]);
        }

        $rawQr = trim((string) ($data['qr_code'] ?? ''));
        $qrRoleSlug = null;

        if ($rawQr !== '') {
            if (preg_match('#[?&]role=([^&]+)#i', $rawQr, $rm)) {
                $qrRoleSlug = strtolower(trim(urldecode($rm[1])));
            }
            if (preg_match('#[?&]qr_token=([^&]+)#i', $rawQr, $qm)) {
                $rawQr = trim(urldecode($qm[1]));
            } else {
                $parsedQuery = parse_url($rawQr, PHP_URL_QUERY);
                if (is_string($parsedQuery) && $parsedQuery !== '') {
                    parse_str($parsedQuery, $queryParams);
                    if (!empty($queryParams['qr_token'])) {
                        $rawQr = trim((string) $queryParams['qr_token']);
                    }
                    if (!empty($queryParams['role'])) {
                        $qrRoleSlug = strtolower(trim((string) $queryParams['role']));
                    }
                }
            }
        }

        $studentId = $data['student_id'] ?? null;
        if (!$studentId && $rawQr !== '') {
            $digitsOnly = preg_replace('/\D+/', '', $rawQr);

            $studentAccount = DB::table('user_account as ua')
                ->leftJoin('profile as p', 'p.id', '=', 'ua.profile_id')
                ->where(function ($q) use ($rawQr, $digitsOnly) {
                    $q->where('ua.qr_token', $rawQr)
                        ->orWhere('ua.username', $rawQr);
                    if ($digitsOnly !== '') {
                        $q->orWhere('p.id_number', $digitsOnly)
                            ->orWhere('ua.qr_token', 'LIKE', '%' . $digitsOnly . '%');
                    }
                })
                ->select('ua.id')
                ->first();

            if (!$studentAccount && Schema::hasTable('user_role') && Schema::hasColumn('user_role', 'credential_number')) {
                $pivot = DB::table('user_role')
                    ->where('credential_number', $rawQr)
                    ->first();
                if ($pivot) {
                    $studentAccount = DB::table('user_account')
                        ->where('id', $pivot->user_id)
                        ->select('id')
                        ->first();
                }
            }

            $studentId = $studentAccount->id ?? null;
        }

        if (!$studentId) {
            Log::warning('QR attendance: estudiante no identificado', [
                'teacher_id' => $teacherId,
                'section_id' => (int) $section->id,
                'qr_code'    => $data['qr_code'] ?? null,
            ]);

            throw ValidationException::withMessages([
                'qr_code' => TeacherMessages::attendanceQrStudentNotFound(),
            ]);
        }

        if ($data['registration_method'] === 'QR') {
            if ($qrRoleSlug !== null && in_array($qrRoleSlug, ['profesor', 'docente', 'teacher', 'coordinador', 'coordinator', 'director'], true)) {
                throw ValidationException::withMessages([
                    'qr_code' => TeacherMessages::attendanceQrWrongRole(),
                ]);
            }

            $isStudentRole = Schema::hasTable('user_role') && Schema::hasTable('system_role')
                ? DB::table('user_role as ur')
                    ->join('system_role as sr', 'sr.id', '=', 'ur.role_id')
                    ->where('ur.user_id', (int) $studentId)
                    ->where('ur.is_active', 1)
                    ->whereIn(DB::raw('LOWER(sr.role_name)'), ['student', 'estudiante', 'alumno'])
                    ->exists()
                : false;

            if (!$isStudentRole) {
                Log::warning('QR attendance: rol de estudiante inactivo o ausente', [
                    'teacher_id' => $teacherId,
                    'student_id' => (int) $studentId,
                    'section_id' => (int) $section->id,
                ]);

                throw ValidationException::withMessages([
                    'qr_code' => TeacherMessages::attendanceQrTeacherNotAllowed(),
                ]);
            }
        }

        $enrolled = DB::table('section_enrollment')
            ->where('section_id', $section->id)
            ->where('student_id', $studentId)
            ->where('period_id', $period->id)
            ->whereIn('status', ['Enrolled', 'Pending', 'Approved'])
            ->exists();

        if (!$enrolled) {
            Log::warning('QR attendance: estudiante no inscrito en la sección', [
                'teacher_id' => $teacherId,
                'student_id' => (int) $studentId,
                'section_id' => (int) $section->id,
                'period_id'  => (int) $period->id,
            ]);

            throw ValidationException::withMessages([
                'student_id' => TeacherMessages::attendanceNotEnrolled(),
            ]);
        }

        $targetDate = $data['session_date'] ?? now()->toDateString();
        $parsedDate = Carbon::createFromFormat('Y-m-d', $targetDate);
        $dayOfWeek = trim((string) ($data['day_of_week'] ?? ''));

        if ($dayOfWeek === '') {
            $dayOfWeek = match ($parsedDate->dayOfWeekIso) {
                1 => 'Lunes',
                2 => 'Martes',
                3 => 'Miércoles',
                4 => 'Jueves',
                5 => 'Viernes',
                6 => 'Sábado',
                7 => 'Domingo',
                default => '',
            };
        }

        $targetWeek = $data['week_number'] ?? null;

        $session = null;

        if (!empty($data['session_id'])) {
            $session = DB::table('class_session')
                ->where('id', $data['session_id'])
                ->where('section_id', $section->id)
                ->first();
        }

        if ($session === null) {
            $session = DB::table('class_session')
                ->where('section_id', $section->id)
                ->where('period_id', $period->id)
                ->where('session_date', $targetDate)
                ->orderByDesc('id')
                ->first();
        }

        if ($session === null) {
            $slots = $this->loadSchedulesBySectionIds([(int) $section->id])->get((int) $section->id, collect());
            $firstSlot = $slots->first();

            $startTime = $section->start_time ?? ($firstSlot['start_time'] ?? '07:00:00');
            $endTime = $section->end_time ?? ($firstSlot['end_time'] ?? '08:30:00');

            $newId = DB::table('class_session')->insertGetId([
                'section_id'        => $section->id,
                'period_id'         => $period->id,
                'opened_by_id'      => $teacherId,
                'session_date'      => $targetDate,
                'start_time'        => $startTime,
                'end_time'          => $endTime,
                'tolerance_minutes' => $section->tolerance_minutes ?? 15,
                'session_type'      => 'Regular',
                'week_number'       => $targetWeek,
                'status'            => 'Open',
                'created_at'        => now(),
            ]);
            $session = DB::table('class_session')->where('id', $newId)->first();
        } elseif ($targetWeek !== null && (int) ($session->week_number ?? 0) !== (int) $targetWeek) {
            DB::table('class_session')
                ->where('id', $session->id)
                ->update(['week_number' => $targetWeek]);
            $session = DB::table('class_session')->where('id', $session->id)->first();
        }

        $finalStatus = $data['registration_method'] === 'QR'
            ? 'Present'
            : $data['attendance_status'];

        $observation = $data['registration_method'] === 'QR'
            ? ($data['observation'] ?? 'Registrado por escaneo QR')
            : ($data['observation'] ?? null);

        $now = now();

        $payload = [
            'registered_by_id'    => $teacherId,
            'attendance_status'   => $finalStatus,
            'registration_method' => $data['registration_method'],
            'observation'         => $observation,
            'recorded_at'         => $now,
        ];

        if (Schema::hasColumn('attendance', 'attendance_date')) {
            $payload['attendance_date'] = $targetDate;
        }
        if (Schema::hasColumn('attendance', 'day_of_week')) {
            $payload['day_of_week'] = $dayOfWeek;
        }

        DB::table('attendance')->updateOrInsert(
            [
                'session_id' => $session->id,
                'student_id' => $studentId,
            ],
            $payload
        );

        return [
            'session_id'          => (int) $session->id,
            'session_date'        => (string) $targetDate,
            'day_of_week'         => $dayOfWeek,
            'week_number'         => $session->week_number !== null ? (int) $session->week_number : null,
            'student_id'          => (int) $studentId,
            'status'              => $finalStatus,
            'registration_method' => $data['registration_method'],
            'observation'         => $observation,
            'recorded_at'         => $now->toIso8601String(),
        ];
    }

    private function loadSchedulesBySectionIds(array $sectionIds): Collection
    {
        if (empty($sectionIds) || !Schema::hasTable('section_schedule')) {
            return collect();
        }

        $hasClassroom = Schema::hasColumn('section_schedule', 'classroom');
        $cols = ['id', 'section_id', 'day_of_week', 'start_time', 'end_time'];
        if ($hasClassroom) {
            $cols[] = 'classroom';
        }

        $rows = DB::table('section_schedule')
            ->whereIn('section_id', $sectionIds)
            ->select($cols)
            ->orderBy('id')
            ->get();

        return $rows->groupBy(fn ($r) => (int) $r->section_id)->map(function ($group) use ($hasClassroom) {
            return $group->map(fn ($r) => [
                'day_of_week' => (string) $r->day_of_week,
                'start_time'  => (string) $r->start_time,
                'end_time'    => (string) $r->end_time,
                'classroom'   => $hasClassroom ? ($r->classroom ?? null) : null,
            ])->values();
        });
    }

    private function formatSchedule($section, Collection $slots): string
    {
        if ($slots->isNotEmpty()) {
            return $slots->map(function (array $slot) {
                $day = self::DAY_LABELS[$slot['day_of_week']] ?? $slot['day_of_week'];
                $start = substr($slot['start_time'], 0, 5);
                $end = substr($slot['end_time'], 0, 5);
                return "{$day} {$start} - {$end}";
            })->implode(' / ');
        }

        $rawDay = $section->day_of_week ?? '';
        $day = self::DAY_LABELS[$rawDay] ?? $rawDay;
        $start = substr((string) ($section->start_time ?? ''), 0, 5);
        $end = substr((string) ($section->end_time ?? ''), 0, 5);

        if ($day === '' && $start === '' && $end === '') {
            return 'Horario por asignar';
        }

        return trim("{$day} {$start}" . ($end !== '' ? " - {$end}" : ''));
    }

    private function resolveClassroom($section, Collection $slots): string
    {
        if (!empty($section->classroom)) {
            return (string) $section->classroom;
        }

        $slotRooms = $slots->pluck('classroom')->filter()->unique()->values();
        if ($slotRooms->isNotEmpty()) {
            return $slotRooms->implode(' / ');
        }

        return 'Por asignar';
    }
}