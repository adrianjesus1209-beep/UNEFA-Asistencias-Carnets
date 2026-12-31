<?php

namespace App\DAO;

use App\DAO\Contracts\AttendanceDAOInterface;
use App\Models\Attendance;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AttendanceDAO implements AttendanceDAOInterface
{
    public function registerAttendance(
        int $sessionId,
        int $studentId,
        string $status,
        string $method,
        ?int $registeredById = null
    ): Attendance {
        return Attendance::updateOrCreate(
            ['session_id' => $sessionId, 'student_id' => $studentId],
            [
                'registered_by_id'    => $registeredById,
                'attendance_status'   => $status,
                'registration_method' => $method,
                'recorded_at'         => now(),
            ]
        );
    }

    public function hasAttendance(int $sessionId, int $studentId): bool
    {
        return Attendance::where('session_id', $sessionId)
            ->where('student_id', $studentId)
            ->exists();
    }

    public function attendanceBySession(int $sessionId): Collection
    {
        return Attendance::with('student.profile')
            ->where('session_id', $sessionId)
            ->get();
    }

    public function percentageByStudentAndSection(int $studentId, int $sectionId): float
    {
        $total = DB::table('class_session')
            ->where('section_id', $sectionId)
            ->where('status', 'Closed')
            ->count();

        if ($total === 0) {
            return 0.0;
        }

        $present = DB::table('attendance')
            ->join('class_session', 'class_session.id', '=', 'attendance.session_id')
            ->where('class_session.section_id', $sectionId)
            ->where('attendance.student_id', $studentId)
            ->whereIn('attendance.attendance_status', ['Present', 'Late'])
            ->count();

        return round(($present / $total) * 100, 2);
    }

    public function historyByStudent(int $studentId, int $limit = 50): Collection
    {
        return Attendance::with(['session.section.subject'])
            ->where('student_id', $studentId)
            ->orderByDesc('recorded_at')
            ->limit($limit)
            ->get();
    }

    public function historyByStudentAndSection(int $studentId, int $sectionId): Collection
    {
        return Attendance::with(['session'])
            ->where('student_id', $studentId)
            ->whereHas('session', function ($query) use ($sectionId) {
                $query->where('section_id', $sectionId);
            })
            ->orderByDesc('recorded_at')
            ->get();
    }

    public function statisticsBySection(int $sectionId): array
    {
        $totalStudents = DB::table('section_enrollment')
            ->where('section_id', $sectionId)
            ->whereIn('status', ['Enrolled', 'Approved'])
            ->count();

        $sessionsCount = DB::table('class_session')
            ->where('section_id', $sectionId)
            ->where('status', 'Closed')
            ->count();

        $attendanceRate = DB::table('attendance')
            ->join('class_session', 'class_session.id', '=', 'attendance.session_id')
            ->where('class_session.section_id', $sectionId)
            ->where('class_session.status', 'Closed')
            ->selectRaw("ROUND(AVG(CASE WHEN attendance_status IN ('Present','Late') THEN 100 ELSE 0 END), 2) as rate")
            ->value('rate');

        return [
            'students'        => $totalStudents,
            'sessions'        => $sessionsCount,
            'attendance_rate' => (float) ($attendanceRate ?? 0),
        ];
    }

    public function globalStatisticsByPeriod(int $periodId): array
    {
        $rate = DB::table('attendance')
            ->join('class_session', 'class_session.id', '=', 'attendance.session_id')
            ->where('class_session.period_id', $periodId)
            ->selectRaw("ROUND(AVG(CASE WHEN attendance_status IN ('Present','Late') THEN 100 ELSE 0 END), 2) as rate")
            ->value('rate');

        return ['attendance_rate' => (float) ($rate ?? 0)];
    }

    public function statisticsByFaculty(int $periodId): array
    {
        return DB::table('attendance')
            ->join('class_session', 'class_session.id', '=', 'attendance.session_id')
            ->join('section', 'section.id', '=', 'class_session.section_id')
            ->join('subject', 'subject.id', '=', 'section.subject_id')
            ->join('career', 'career.id', '=', 'subject.career_id')
            ->where('class_session.period_id', $periodId)
            ->groupBy('career.id', 'career.career_name')
            ->selectRaw("career.id, career.career_name,
                ROUND(AVG(CASE WHEN attendance_status IN ('Present','Late') THEN 100 ELSE 0 END), 2) as rate")
            ->get()
            ->toArray();
    }

    public function attendanceOfTeacherToday(int $teacherId, string $date): array
    {
        $sessionsToday = DB::table('class_session')
            ->join('section', 'section.id', '=', 'class_session.section_id')
            ->where('section.teacher_id', $teacherId)
            ->where('class_session.session_date', $date)
            ->count();

        return ['sessions_today' => $sessionsToday];
    }

    public function countQrAccessesByPeriod(int $periodId): int
    {
        return Attendance::query()
            ->join('class_session', 'class_session.id', '=', 'attendance.session_id')
            ->where('class_session.period_id', $periodId)
            ->where('attendance.registration_method', 'QR')
            ->count();
    }

    public function byCareerAndPeriod(int $careerId, int $periodId): Collection
    {
        if (
            !Schema::hasTable('attendance') ||
            !Schema::hasTable('class_session') ||
            !Schema::hasTable('section') ||
            !Schema::hasTable('subject')
        ) {
            return collect();
        }

        $studentRows = DB::table('attendance as a')
            ->join('class_session as cs', 'cs.id', '=', 'a.session_id')
            ->join('section as s', 's.id', '=', 'cs.section_id')
            ->join('subject as sub', 'sub.id', '=', 's.subject_id')
            ->where('sub.career_id', $careerId)
            ->where('cs.period_id', $periodId)
            ->select([
                'a.id',
                'a.session_id',
                'a.attendance_status',
                'a.registration_method',
                'a.recorded_at',
                's.id as section_id',
                's.section_name',
            ])
            ->get();

        if (!Schema::hasTable('teacher_attendance')) {
            return $studentRows;
        }

        $teacherRows = DB::table('teacher_attendance as ta')
            ->join('class_session as cs', 'cs.id', '=', 'ta.session_id')
            ->join('section as s', 's.id', '=', 'cs.section_id')
            ->join('subject as sub', 'sub.id', '=', 's.subject_id')
            ->where('sub.career_id', $careerId)
            ->where('cs.period_id', $periodId)
            ->select([
                'ta.id',
                'ta.session_id',
                'ta.attendance_status',
                'ta.registration_method',
                'ta.recorded_at',
                's.id as section_id',
                's.section_name',
            ])
            ->get();

        return $studentRows->concat($teacherRows)->values();
    }

    public function findTeacherByQrOrCredential(string $qrCode): ?object
    {
        $clean = trim($qrCode);
        if ($clean === '') {
            return null;
        }

        $digitsOnly = preg_replace('/\D+/', '', $clean);

        return DB::table('user_account as ua')
            ->join('user_role as ur', 'ur.user_id', '=', 'ua.id')
            ->join('system_role as sr', 'sr.id', '=', 'ur.role_id')
            ->leftJoin('profile as p', 'p.id', '=', 'ua.profile_id')
            ->where('ur.is_active', 1)
            ->whereIn('sr.role_name', ['Teacher', 'Professor', 'Docente'])
            ->where(function ($q) use ($clean, $digitsOnly) {
                $q->where('ua.qr_token', $clean)
                    ->orWhere('ur.credential_number', $clean)
                    ->orWhere('p.id_number', $clean);

                if ($digitsOnly !== '' && $digitsOnly !== $clean) {
                    $q->orWhere('p.id_number', $digitsOnly);
                }
            })
            ->select(
                'ua.*',
                'p.first_name',
                'p.last_name',
                'p.id_type',
                'p.id_number',
                'ur.credential_number'
            )
            ->first();
    }

    private function spanishDayOfWeek(Carbon $date): string
    {
        return match ($date->dayOfWeekIso) {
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

    public function markProfessorAttendance(
        int $teacherId,
        int $careerId,
        int $periodId,
        ?int $sectionId,
        string $status,
        string $method,
        ?int $registeredById = null,
        ?string $observation = null,
        ?int $sessionId = null
    ): array {
        $sectionQuery = DB::table('section as s')
            ->join('subject as sub', 'sub.id', '=', 's.subject_id')
            ->where('s.teacher_id', $teacherId)
            ->where('s.period_id', $periodId)
            ->where('sub.career_id', $careerId);

        if ($sectionId !== null) {
            $sectionQuery->where('s.id', $sectionId);
        }

        $section = $sectionQuery
            ->orderByRaw("CASE WHEN s.status = 'Active' THEN 0 ELSE 1 END")
            ->select('s.*')
            ->first();

        abort_if($section === null, 404, 'El profesor no tiene una sección asignada en esta carrera y período.');

        $session = null;
        if ($sessionId !== null && $sessionId > 0 && Schema::hasTable('class_session')) {
            $session = DB::table('class_session')
                ->where('id', $sessionId)
                ->where('section_id', $section->id)
                ->where('period_id', $periodId)
                ->first();
        }

        if (!$session) {
            $session = DB::table('class_session')
                ->where('section_id', $section->id)
                ->where('period_id', $periodId)
                ->where('session_date', now()->toDateString())
                ->orderByDesc('id')
                ->first();
        }

        if (!$session) {
            $createdSessionId = DB::table('class_session')->insertGetId([
                'section_id'        => $section->id,
                'period_id'         => $periodId,
                'opened_by_id'      => $registeredById ?? $teacherId,
                'session_date'      => now()->toDateString(),
                'start_time'        => now()->toTimeString(),
                'tolerance_minutes' => 15,
                'session_type'      => 'Regular',
                'status'            => 'Open',
                'observations'      => 'Sesión generada por control de asistencia docente',
            ]);
            $session = DB::table('class_session')->where('id', $createdSessionId)->first();
        }

        $now = now();

        if (Schema::hasTable('teacher_attendance')) {
            $payload = [
                'registered_by_id'    => $registeredById,
                'attendance_status'   => $status,
                'registration_method' => $method,
                'observation'         => $observation,
                'recorded_at'         => $now,
            ];

            if (Schema::hasColumn('teacher_attendance', 'career_id')) {
                $payload['career_id'] = $careerId;
            }
            if (Schema::hasColumn('teacher_attendance', 'period_id')) {
                $payload['period_id'] = $periodId;
            }
            if (Schema::hasColumn('teacher_attendance', 'section_id')) {
                $payload['section_id'] = (int) $section->id;
            }
            if (Schema::hasColumn('teacher_attendance', 'attendance_date')) {
                $payload['attendance_date'] = $now->toDateString();
            }
            if (Schema::hasColumn('teacher_attendance', 'day_of_week')) {
                $payload['day_of_week'] = $this->spanishDayOfWeek($now);
            }
            if (Schema::hasColumn('teacher_attendance', 'updated_at')) {
                $payload['updated_at'] = $now;
            }

            DB::table('teacher_attendance')->updateOrInsert(
                [
                    'session_id' => $session->id,
                    'teacher_id' => $teacherId,
                ],
                $payload
            );
        }

        return [
            'section_id'          => (int) $section->id,
            'session_id'          => (int) $session->id,
            'teacher_id'          => $teacherId,
            'attendance_status'   => $status,
            'registration_method' => $method,
            'recorded_at'         => $now->toIso8601String(),
        ];
    }

    public function closeExpiredSessionsAndMarkAbsences(int $periodId, ?string $beforeDate = null): int
    {
        $cutoffDate = $beforeDate ?? now()->toDateString();
        $processed = 0;

        $openSessions = DB::table('class_session')
            ->where('period_id', $periodId)
            ->where('status', 'Open')
            ->where('session_date', '<', $cutoffDate)
            ->get();

        foreach ($openSessions as $session) {
            $enrolledIds = DB::table('section_enrollment')
                ->where('section_id', $session->section_id)
                ->where('period_id', $session->period_id)
                ->whereIn('status', ['Enrolled', 'Pending', 'Approved'])
                ->pluck('student_id');

            foreach ($enrolledIds as $studentId) {
                $exists = DB::table('attendance')
                    ->where('session_id', $session->id)
                    ->where('student_id', $studentId)
                    ->exists();

                if (!$exists) {
                    DB::table('attendance')->insert([
                        'session_id'          => $session->id,
                        'student_id'          => $studentId,
                        'registered_by_id'    => $session->opened_by_id,
                        'attendance_status'   => 'Absent',
                        'registration_method' => 'Manual',
                        'observation'         => 'Inasistencia automática al cierre de sesión',
                        'recorded_at'         => now(),
                    ]);
                    $processed++;
                }
            }

            $section = DB::table('section')->where('id', $session->section_id)->first();
            $teacherId = $section->teacher_id ?? null;

            if ($teacherId && Schema::hasTable('teacher_attendance')) {
                $teacherRecord = DB::table('teacher_attendance')
                    ->where('session_id', $session->id)
                    ->where('teacher_id', $teacherId)
                    ->first();

                $alreadyPresent = $teacherRecord && in_array(
                    strtolower((string) ($teacherRecord->attendance_status ?? '')),
                    ['present', 'asistente', 'late'],
                    true
                );

                if (!$alreadyPresent) {
                    $now = now();
                    $teacherPayload = [
                        'registered_by_id'    => $session->opened_by_id,
                        'attendance_status'   => 'Absent',
                        'registration_method' => 'Manual',
                        'observation'         => 'Inasistencia automática: no escaneado ni marcado manualmente como asistente',
                        'recorded_at'         => $now,
                    ];

                    if (Schema::hasColumn('teacher_attendance', 'period_id')) {
                        $teacherPayload['period_id'] = (int) $session->period_id;
                    }
                    if (Schema::hasColumn('teacher_attendance', 'section_id')) {
                        $teacherPayload['section_id'] = (int) $session->section_id;
                    }
                    if (Schema::hasColumn('teacher_attendance', 'attendance_date')) {
                        $teacherPayload['attendance_date'] = $now->toDateString();
                    }
                    if (Schema::hasColumn('teacher_attendance', 'day_of_week')) {
                        $teacherPayload['day_of_week'] = $this->spanishDayOfWeek($now);
                    }
                    if (Schema::hasColumn('teacher_attendance', 'updated_at')) {
                        $teacherPayload['updated_at'] = $now;
                    }

                    DB::table('teacher_attendance')->updateOrInsert(
                        [
                            'session_id' => $session->id,
                            'teacher_id' => $teacherId,
                        ],
                        $teacherPayload
                    );
                    $processed++;
                }
            }

            DB::table('class_session')
                ->where('id', $session->id)
                ->update([
                    'status'   => 'Closed',
                    'end_time' => $session->end_time ?? now()->toTimeString(),
                ]);
        }

        return $processed;
    }

    /* ============================================================
     * ASISTENCIA REAL (cruce con section_enrollment + class_session)
     * ============================================================ */

    /**
     * Asistencia real de una carrera en un período.
     *
     * Numerador: (Present + Late) en TODAS las sesiones cerradas de la carrera.
     * Denominador: total de estudiantes inscritos × total de sesiones cerradas.
     *
     * Cuenta las ausencias "implícitas" (estudiantes que nunca fueron escaneados)
     * en el denominador, evitando inflar el porcentaje.
     */
    public function careerAttendanceRate(int $careerId, int $periodId): float
    {
        $sectionIds = DB::table('section as sec')
            ->join('subject as sub', 'sec.subject_id', '=', 'sub.id')
            ->where('sub.career_id', $careerId)
            ->where('sec.period_id', $periodId)
            ->pluck('sec.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($sectionIds)) {
            return 0.0;
        }

        $totalSessions = DB::table('class_session')
            ->whereIn('section_id', $sectionIds)
            ->where('period_id', $periodId)
            ->where('status', 'Closed')
            ->count();

        if ($totalSessions === 0) {
            return 0.0;
        }

        $totalStudents = DB::table('section_enrollment')
            ->whereIn('section_id', $sectionIds)
            ->where('period_id', $periodId)
            ->whereIn('status', ['Enrolled', 'Approved'])
            ->count();

        if ($totalStudents === 0) {
            return 0.0;
        }

        $presentCount = DB::table('attendance')
            ->join('class_session', 'class_session.id', '=', 'attendance.session_id')
            ->whereIn('class_session.section_id', $sectionIds)
            ->where('class_session.period_id', $periodId)
            ->where('class_session.status', 'Closed')
            ->whereIn('attendance.attendance_status', ['Present', 'Late'])
            ->count();

        $denominator = $totalStudents * $totalSessions;

        if ($denominator <= 0) {
            return 0.0;
        }

        return round(($presentCount / $denominator) * 100, 2);
    }

    /**
     * Asistencia real de una sección en un período.
     *
     * Misma fórmula que careerAttendanceRate pero acotada a una sección.
     */
    public function sectionAttendanceRate(int $sectionId, int $periodId): float
    {
        $totalSessions = DB::table('class_session')
            ->where('section_id', $sectionId)
            ->where('period_id', $periodId)
            ->where('status', 'Closed')
            ->count();

        if ($totalSessions === 0) {
            return 0.0;
        }

        $totalStudents = DB::table('section_enrollment')
            ->where('section_id', $sectionId)
            ->where('period_id', $periodId)
            ->whereIn('status', ['Enrolled', 'Approved'])
            ->count();

        if ($totalStudents === 0) {
            return 0.0;
        }

        $presentCount = DB::table('attendance')
            ->join('class_session', 'class_session.id', '=', 'attendance.session_id')
            ->where('class_session.section_id', $sectionId)
            ->where('class_session.period_id', $periodId)
            ->where('class_session.status', 'Closed')
            ->whereIn('attendance.attendance_status', ['Present', 'Late'])
            ->count();

        $denominator = $totalStudents * $totalSessions;

        if ($denominator <= 0) {
            return 0.0;
        }

        return round(($presentCount / $denominator) * 100, 2);
    }
}