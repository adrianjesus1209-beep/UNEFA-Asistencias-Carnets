<?php

namespace App\Http\Controllers;

use App\DAO\Contracts\AcademicPeriodDAOInterface;
use App\DAO\Contracts\AttendanceDAOInterface;
use App\DAO\Contracts\AuditLogDAOInterface;
use App\DAO\Contracts\ClassSessionDAOInterface;
use App\DAO\Contracts\SectionDAOInterface;
use App\DAO\Contracts\UserAccountDAOInterface;
use App\Http\Requests\Teacher\TeacherDashboardRequest;
use App\Support\AuthMessages;
use App\Support\Sanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function __construct(
        private readonly UserAccountDAOInterface $userDAO,
        private readonly AcademicPeriodDAOInterface $periodDAO,
        private readonly SectionDAOInterface $sectionDAO,
        private readonly ClassSessionDAOInterface $sessionDAO,
        private readonly AttendanceDAOInterface $attendanceDAO,
        private readonly AuditLogDAOInterface $auditLogDAO,
    ) {}

    public function index(TeacherDashboardRequest $request): View
    {
        $user = $request->user();
        abort_if($user === null, 403, AuthMessages::unauthenticated());

        $period = $this->periodDAO->active();
        abort_if($period === null, 403, AuthMessages::noActivePeriod());

        $sections = $this->sectionDAO->activeSectionsByTeacher((int) $user->id, (int) $period->id);

        $sectionCards = $sections->map(function ($section) {
            $stats = $this->attendanceDAO->statisticsBySection((int) $section->id);
            $rate = (float) ($stats['attendance_rate'] ?? 0);

            return [
                'id'          => (int) $section->id,
                'nombre'      => $section->section_name,
                'seccion'     => $section->section_name,
                'materia'     => $section->subject?->subject_name ?? 'Materia',
                'codigo'      => $section->subject?->subject_code ?? 'N/A',
                'aula'        => $section->classroom,
                'horario'     => $this->formatSchedule($section),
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

        $totalSessions = $this->sessionDAO->countSessionsByTeacher((int) $user->id, (int) $period->id);
        $profile = $user->profile;

        $bannerData = [
            'nombre'       => Sanitizer::clean($profile?->getFullNameAttribute() ?? $user->username) ?? 'Docente',
            'cedula'       => strtoupper((string) ($profile?->id_type ?? 'V')) . '-' . (Sanitizer::cedula((string) ($profile?->id_number ?? '')) ?? '00000000'),
            'departamento' => Sanitizer::clean((string) ($profile?->job_title ?? 'Dpto. Académico')) ?? 'Dpto. Académico',
            'subtitulo'    => 'Dedicación Exclusiva',
            'matricula'    => 'DOC-UNEFA-' . str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
        ];

        $this->auditLogDAO->log(
            (int) $user->id,
            'teacher.dashboard.view',
            'Consulta panel docente',
            $request->ip()
        );

        return view('dashboard.teacher', [
            'bannerData'    => $bannerData,
            'sectionCards'  => $sectionCards,
            'totalSections' => $totalSections,
            'totalStudents' => $totalStudents,
            'globalRate'    => $globalRate,
            'totalSessions' => $totalSessions,
            'period'        => $period,
        ]);
    }

    public function coursesApi(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['message' => AuthMessages::unauthenticated()], 401);
        }

        $teacherId = (int) $user->id;
        $period = DB::table('academic_period')
            ->where('status', 'Active')
            ->orderByDesc('id')
            ->first();

        if ($period === null) {
            return response()->json([
                'courses'        => [],
                'total_sessions' => 0,
            ]);
        }

        $sections = DB::table('section as s')
            ->join('subject as sub', 'sub.id', '=', 's.subject_id')
            ->where('s.teacher_id', $teacherId)
            ->where('s.period_id', $period->id)
            ->where('s.status', 'Active')
            ->select(
                's.id',
                's.section_name',
                's.day_of_week',
                's.start_time',
                's.end_time',
                's.classroom',
                'sub.subject_code',
                'sub.subject_name'
            )
            ->orderBy('s.id')
            ->get();

        $sectionIds = $sections->pluck('id')->all();
        $totalSessions = empty($sectionIds)
            ? 0
            : (int) DB::table('class_session')
                ->where('period_id', $period->id)
                ->whereIn('section_id', $sectionIds)
                ->count();

        $courses = $sections->map(function ($sec) use ($period) {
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

            $attendanceRows = empty($sessionIds)
                ? collect()
                : DB::table('attendance')
                    ->whereIn('session_id', $sessionIds)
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
                &$totalPresentCourse,
                &$totalLateCourse,
                &$totalExcusedCourse,
                &$totalAbsentCourse
            ) {
                $stRecords = $attendanceRows->where('student_id', $st->student_id);

                $history = $sessions->sortByDesc('session_date')->sortByDesc('id')->map(function ($ses) use ($stRecords) {
                    $rec = $stRecords->firstWhere('session_id', $ses->id);
                    $status = $rec->attendance_status ?? 'Absent';

                    return [
                        'session_id'          => (int) $ses->id,
                        'week_number'         => $ses->week_number !== null ? (int) $ses->week_number : null,
                        'session_date'        => (string) $ses->session_date,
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
                'id'              => (int) $sec->id,
                'section'         => (string) $sec->section_name,
                'name'            => (string) $sec->subject_name,
                'subject_code'    => (string) $sec->subject_code,
                'room'            => (string) $sec->classroom,
                'schedule'        => $this->formatSchedule($sec),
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

        return response()->json([
            'courses'        => $courses,
            'total_sessions' => $totalSessions,
        ]);
    }

    public function storeAttendanceApi(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['message' => AuthMessages::unauthenticated()], 401);
        }

        $validated = $request->validate([
            'section_id'          => ['required', 'integer'],
            'student_id'          => ['nullable', 'integer'],
            'qr_code'             => ['nullable', 'string', 'max:150'],
            'attendance_status'   => ['required', 'in:Present,Late,Absent,Excused'],
            'registration_method' => ['required', 'in:QR,Manual'],
            'observation'         => ['nullable', 'string', 'max:255'],
            'session_id'          => ['nullable', 'integer'],
            'session_date'        => ['nullable', 'date_format:Y-m-d'],
            'week_number'         => ['nullable', 'integer', 'min:1', 'max:52'],
        ]);

        $teacherId = (int) $user->id;
        $period = DB::table('academic_period')
            ->where('status', 'Active')
            ->orderByDesc('id')
            ->first();

        if ($period === null) {
            return response()->json(['message' => 'No hay período académico activo.'], 422);
        }

        $section = DB::table('section')
            ->where('id', $validated['section_id'])
            ->where('teacher_id', $teacherId)
            ->where('period_id', $period->id)
            ->first();

        if ($section === null) {
            return response()->json(['message' => 'Sección no encontrada o no asignada al docente.'], 404);
        }

        $studentId = $validated['student_id'] ?? null;
        if (!$studentId && !empty($validated['qr_code'])) {
            $code = trim((string) $validated['qr_code']);
            $digitsOnly = preg_replace('/\D+/', '', $code);

            $studentAccount = DB::table('user_account as ua')
                ->join('profile as p', 'p.id', '=', 'ua.profile_id')
                ->where(function ($q) use ($code, $digitsOnly) {
                    $q->where('ua.qr_token', $code)
                        ->orWhere('ua.username', $code);
                    if ($digitsOnly !== '') {
                        $q->orWhere('p.id_number', $digitsOnly)
                            ->orWhere('ua.qr_token', 'LIKE', '%' . $digitsOnly . '%');
                    }
                })
                ->select('ua.id')
                ->first();

            $studentId = $studentAccount->id ?? null;
        }

        if (!$studentId) {
            return response()->json(['message' => 'No se identificó al estudiante del carnet QR.'], 404);
        }

        $enrolled = DB::table('section_enrollment')
            ->where('section_id', $section->id)
            ->where('student_id', $studentId)
            ->where('period_id', $period->id)
            ->exists();

        if (!$enrolled) {
            return response()->json(['message' => 'El estudiante no está inscrito en esta sección.'], 422);
        }

        $targetDate = $validated['session_date'] ?? now()->toDateString();
        $targetWeek = $validated['week_number'] ?? null;

        $session = null;

        if (!empty($validated['session_id'])) {
            $session = DB::table('class_session')
                ->where('id', $validated['session_id'])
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
            $newId = DB::table('class_session')->insertGetId([
                'section_id'        => $section->id,
                'period_id'         => $period->id,
                'opened_by_id'      => $teacherId,
                'session_date'      => $targetDate,
                'start_time'        => $section->start_time,
                'end_time'          => $section->end_time,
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

        $finalStatus = $validated['registration_method'] === 'QR'
            ? 'Present'
            : $validated['attendance_status'];

        $now = now();

        DB::table('attendance')->updateOrInsert(
            [
                'session_id' => $session->id,
                'student_id' => $studentId,
            ],
            [
                'registered_by_id'    => $teacherId,
                'attendance_status'   => $finalStatus,
                'registration_method' => $validated['registration_method'],
                'observation'         => $validated['observation'] ?? null,
                'recorded_at'         => $now,
            ]
        );

        return response()->json([
            'ok'           => true,
            'session_id'   => (int) $session->id,
            'session_date' => (string) $session->session_date,
            'week_number'  => $session->week_number !== null ? (int) $session->week_number : null,
            'student_id'   => (int) $studentId,
            'status'       => $finalStatus,
            'recorded_at'  => $now->toIso8601String(),
            'message'      => 'Asistencia guardada en la base de datos.',
        ]);
    }

    private function formatSchedule($section): string
    {
        $days = [
            'Monday' => 'Lun', 'Tuesday' => 'Mar', 'Wednesday' => 'Mié',
            'Thursday' => 'Jue', 'Friday' => 'Vie', 'Saturday' => 'Sáb', 'Sunday' => 'Dom',
        ];
        $day = $days[$section->day_of_week] ?? $section->day_of_week;
        return "{$day} " . substr((string) $section->start_time, 0, 5) . ' - ' . substr((string) $section->end_time, 0, 5);
    }
}