<?php

namespace App\Services\Coordinator;

use App\DAO\Contracts\AcademicPeriodDAOInterface;
use App\DAO\Contracts\AttendanceDAOInterface;
use App\DAO\Contracts\SectionDAOInterface;
use App\DAO\Contracts\UserAccountDAOInterface;
use App\Support\Coordinator\CoordinatorMessages;
use App\Support\Coordinator\ScheduleSlotHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TeacherAttendanceService
{
    public function __construct(
        private readonly AttendanceDAOInterface $attendanceDAO,
        private readonly SectionDAOInterface $sectionDAO,
        private readonly AcademicPeriodDAOInterface $periodDAO,
        private readonly UserAccountDAOInterface $userAccountDAO,
        private readonly ScheduleService $scheduleService,
    ) {}

    public function scanQr(int $actorId, int $careerId, array $careerIds, array $data): array
    {
        $qrCode = trim((string) $data['qr_code']);
        $status = $data['status'] ?? 'Present';
        $method = $data['registration_method'] ?? 'QR';

        if (preg_match('#[?&]qr_token=([^&]+)#', $qrCode, $m)) {
            $qrCode = urldecode($m[1]);
        }

        $teacher = $this->attendanceDAO->findTeacherByQrOrCredential($qrCode);
        if ($teacher === null && Schema::hasTable('user_account')) {
            $digitsOnly = preg_replace('/\D+/', '', $qrCode);
            $teacher = DB::table('user_account as ua')
                ->leftJoin('profile as p', 'ua.profile_id', '=', 'p.id')
                ->where(function ($q) use ($qrCode, $digitsOnly) {
                    $q->where('ua.qr_token', $qrCode);
                    if ($digitsOnly !== '') {
                        $q->orWhere('p.id_number', $digitsOnly);
                    }
                })
                ->select(['ua.id', 'ua.username', 'p.first_name', 'p.last_name', 'p.id_number'])
                ->first();
        }

        if ($teacher === null) {
            return ['ok' => false, 'message' => CoordinatorMessages::QR_TEACHER_NOT_FOUND, 'status' => 404];
        }

        $isTeacherRole = Schema::hasTable('user_role') && Schema::hasTable('system_role')
            ? DB::table('user_role as ur')
                ->join('system_role as sr', 'sr.id', '=', 'ur.role_id')
                ->where('ur.user_id', (int) $teacher->id)
                ->where('ur.is_active', 1)
                ->whereIn('sr.role_name', ['Teacher', 'Professor', 'Docente'])
                ->exists()
            : false;

        if (!$isTeacherRole) {
            return ['ok' => false, 'message' => CoordinatorMessages::QR_NOT_TEACHER, 'status' => 403];
        }

        $activePeriod = $this->periodDAO->active();
        if ($activePeriod === null) {
            return ['ok' => false, 'message' => CoordinatorMessages::NO_ACTIVE_PERIOD_SHORT, 'status' => 422];
        }

        $sectionId = isset($data['section_id']) ? (int) $data['section_id'] : null;
        if ($sectionId !== null) {
            $section = $this->sectionDAO->findInCareers($sectionId, $careerIds);
            if ($section === null) {
                return ['ok' => false, 'message' => CoordinatorMessages::SECTION_NOT_FOUND, 'status' => 404];
            }
        } else {
            $sections = $this->sectionDAO->activeSectionsByTeacher((int) $teacher->id, (int) $activePeriod->id);
            $section = $sections->first();
        }

        $sessionId = $section
            ? $this->scheduleService->resolveOrCreateSessionForSection($section, (int) $activePeriod->id, $actorId)
            : null;

        $now = now();
        $attendanceDate = $now->toDateString();
        $dayOfWeek = ScheduleSlotHelper::spanishDayOfWeek($now);
        $observation = $data['observation'] ?? ($method === 'Manual'
            ? "Asistencia manual ({$status}) registrada por coordinación"
            : "Asistencia ({$status}) confirmada por escaneo QR ({$qrCode})");

        DB::table('teacher_attendance')->updateOrInsert(
            [
                'session_id' => $sessionId,
                'teacher_id' => (int) $teacher->id,
            ],
            [
                'career_id'           => $careerId,
                'period_id'           => (int) $activePeriod->id,
                'section_id'          => $section ? (int) $section->id : $sectionId,
                'attendance_date'     => $attendanceDate,
                'day_of_week'         => $dayOfWeek,
                'attendance_status'   => $status,
                'registration_method' => $method,
                'registered_by_id'    => $actorId,
                'observation'         => $observation,
                'recorded_at'         => $now,
                'updated_at'          => $now,
            ]
        );

        $detail = DB::table('teacher_attendance as ta')
            ->leftJoin('section as sec', 'sec.id', '=', 'ta.section_id')
            ->leftJoin('subject as sub', 'sub.id', '=', 'sec.subject_id')
            ->leftJoin('academic_period as ap', 'ap.id', '=', 'ta.period_id')
            ->where('ta.teacher_id', (int) $teacher->id)
            ->when($sessionId !== null, fn ($q) => $q->where('ta.session_id', $sessionId))
            ->orderByDesc('ta.id')
            ->select([
                'ta.*', 'sec.section_name', 'sec.classroom',
                'sub.subject_code', 'sub.subject_name', 'ap.period_name',
            ])
            ->first();

        return [
            'ok'         => true,
            'session_id' => $sessionId,
            'message'    => $method === 'Manual'
                ? "Profesor marcado como {$status} manualmente."
                : "Profesor marcado como {$status} mediante QR.",
            'status'     => $status,
            'teacher'    => [
                'id'         => (int) $teacher->id,
                'first_name' => $teacher->first_name ?? null,
                'last_name'  => $teacher->last_name ?? null,
                'id_number'  => $teacher->id_number ?? null,
            ],
            'attendance' => $detail,
        ];
    }

    public function list(int $careerId, array $filters): array
    {
        $query = DB::table('teacher_attendance as ta')
            ->leftJoin('user_account as ua', 'ua.id', '=', 'ta.teacher_id')
            ->leftJoin('profile as p', 'p.id', '=', 'ua.profile_id')
            ->leftJoin('section as sec', 'sec.id', '=', 'ta.section_id')
            ->leftJoin('subject as sub', 'sub.id', '=', 'sec.subject_id')
            ->leftJoin('academic_period as ap', 'ap.id', '=', 'ta.period_id')
            ->where(function ($q) use ($careerId) {
                $q->where('ta.career_id', $careerId)->orWhereNull('ta.career_id');
            });

        if (!empty($filters['teacher_id'])) {
            $query->where('ta.teacher_id', (int) $filters['teacher_id']);
        }
        if (!empty($filters['period_id'])) {
            $query->where('ta.period_id', (int) $filters['period_id']);
        }
        if (!empty($filters['date'])) {
            $query->where('ta.attendance_date', (string) $filters['date']);
        }

        $records = $query
            ->orderByDesc('ta.attendance_date')
            ->orderByDesc('ta.id')
            ->select([
                'ta.*',
                'p.first_name', 'p.last_name', 'p.id_number',
                'sec.section_name', 'sec.classroom',
                'sub.subject_code', 'sub.subject_name',
                'ap.period_name',
            ])
            ->get();

        return ['ok' => true, 'data' => $records];
    }
}