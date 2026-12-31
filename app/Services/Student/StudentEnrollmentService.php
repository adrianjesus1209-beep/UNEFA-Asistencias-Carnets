<?php

namespace App\Services\Student;

use App\DAO\Contracts\AcademicPeriodDAOInterface;
use App\DAO\Contracts\SectionEnrollmentDAOInterface;
use App\Models\SectionEnrollment;
use App\Support\StudentMessages;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StudentEnrollmentService
{
    public function __construct(
        private readonly AcademicPeriodDAOInterface $academicPeriodDAO,
        private readonly SectionEnrollmentDAOInterface $sectionEnrollmentDAO,
        private readonly StudentDashboardService $studentDashboardService,
    ) {}

    /**
     * Oferta de inscripción para el estudiante autenticado.
     *
     * @return array{status:int, body:array<string,mixed>}
     */
    public function buildOffer(int $userId): array
    {
        if (! $this->studentDashboardService->hasActiveStudentRole($userId)) {
            return $this->offerError(403, StudentMessages::studentOnlyForEnrollment());
        }

        $careerId = $this->resolveCareerId($userId);
        if ($careerId <= 0) {
            return $this->offerError(422, StudentMessages::noCareerAssigned());
        }

        $activePeriod = $this->academicPeriodDAO->active();
        if (! $activePeriod) {
            return [
                'status' => 200,
                'body'   => [
                    'ok'                     => true,
                    'has_active_period'      => false,
                    'period_available'       => false,
                    'show_enrollment_module' => false,
                    'can_enroll'             => false,
                    'period'                 => null,
                    'message'                => StudentMessages::noActivePeriod(),
                    'semesters'              => [],
                ],
            ];
        }

        $periodId = (int) $activePeriod->id;

        if ($this->isPeriodFinishedForCareer($careerId, $periodId)) {
            return [
                'status' => 200,
                'body'   => [
                    'ok'                     => true,
                    'has_active_period'      => false,
                    'period_available'       => false,
                    'show_enrollment_module' => false,
                    'can_enroll'             => false,
                    'period'                 => [
                        'id'     => $periodId,
                        'name'   => (string) ($activePeriod->period_name ?? $activePeriod->id),
                        'status' => 'Finished',
                    ],
                    'message'                => StudentMessages::periodFinished(),
                    'semesters'              => [],
                ],
            ];
        }

        if ($this->isStudentAlreadyEnrolledInPeriod($userId, $periodId)) {
            return [
                'status' => 200,
                'body'   => [
                    'ok'                         => true,
                    'has_active_period'          => true,
                    'period_available'           => false,
                    'already_enrolled_in_period' => true,
                    'show_enrollment_module'     => false,
                    'can_enroll'                 => false,
                    'period'                     => [
                        'id'         => $periodId,
                        'name'       => (string) ($activePeriod->period_name ?? $periodId),
                        'start_date' => $activePeriod->start_date ?? null,
                        'status'     => (string) ($activePeriod->status ?? 'Active'),
                    ],
                    'semesters'                  => [],
                ],
            ];
        }

        $semestersOut = $this->buildSemestersOffer($careerId, $periodId);
        $hasOffer     = count($semestersOut) > 0;

        return [
            'status' => 200,
            'body'   => [
                'ok'                         => true,
                'has_active_period'          => true,
                'period_available'           => $hasOffer,
                'already_enrolled_in_period' => false,
                'show_enrollment_module'     => $hasOffer,
                'can_enroll'                 => $hasOffer,
                'period'                     => [
                    'id'         => $periodId,
                    'name'       => (string) ($activePeriod->period_name ?? $periodId),
                    'start_date' => $activePeriod->start_date ?? null,
                    'status'     => (string) ($activePeriod->status ?? 'Active'),
                ],
                'semesters'                  => $semestersOut,
            ],
        ];
    }

    /**
     * Inscribe al estudiante en las secciones indicadas.
     *
     * @param  array<int,int>  $sectionIds
     * @return array{status:int, body:array<string,mixed>}
     */
    public function enroll(int $studentId, array $sectionIds): array
    {
        if (! $this->studentDashboardService->hasActiveStudentRole($studentId)) {
            return $this->enrollError(403, StudentMessages::studentOnlyForEnroll());
        }

        $careerId = $this->resolveCareerId($studentId);
        if ($careerId <= 0) {
            return $this->enrollError(422, StudentMessages::noCareerAssigned());
        }

        $activePeriod = $this->academicPeriodDAO->active();
        if (! $activePeriod) {
            return $this->enrollError(422, StudentMessages::noActivePeriodForEnroll());
        }

        $periodId = (int) $activePeriod->id;

        if ($this->isPeriodFinishedForCareer($careerId, $periodId)) {
            return $this->enrollError(422, StudentMessages::periodFinished());
        }

        if ($this->isStudentAlreadyEnrolledInPeriod($studentId, $periodId)) {
            return [
                'status' => 422,
                'body'   => [
                    'ok'                     => false,
                    'show_enrollment_module' => false,
                    'message'                => StudentMessages::alreadyEnrolledInPeriod(),
                ],
            ];
        }

        $sectionIds = array_values(array_unique(array_map('intval', $sectionIds)));

        $rows = $this->loadValidSections($sectionIds, $careerId, $periodId);

        if ($rows->count() !== count($sectionIds)) {
            return $this->enrollError(422, StudentMessages::sectionsNotFound());
        }

        $subjectIds = $rows->pluck('subject_id')->all();
        if (count($subjectIds) !== count(array_unique($subjectIds))) {
            return $this->enrollError(422, StudentMessages::duplicateSubject());
        }

        $conflict = $this->detectScheduleConflict($rows);
        if ($conflict !== null) {
            return $this->enrollError(422, $conflict);
        }

        $currentSemester = $this->resolveCurrentSemester($rows, $studentId);
        $now = now();

        DB::transaction(function () use ($studentId, $periodId, $currentSemester, $rows, $now) {
            foreach ($rows as $r) {
                $sectionId = (int) $r->id;

                $existing = SectionEnrollment::where('student_id', $studentId)
                    ->where('section_id', $sectionId)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'period_id'                => $periodId,
                        'status'                   => 'Enrolled',
                        'is_dragged'               => false,
                        'validated_by_coordinator' => false,
                        'is_cycle_closed'          => false,
                        'assigned_at'              => $now,
                        'updated_at'               => $now,
                    ]);
                } else {
                    $this->sectionEnrollmentDAO->createEnrollment([
                        'student_id'               => $studentId,
                        'section_id'               => $sectionId,
                        'period_id'                => $periodId,
                        'status'                   => 'Enrolled',
                        'is_dragged'               => false,
                        'final_grade'              => 0,
                        'validated_by_coordinator' => false,
                        'is_cycle_closed'          => false,
                        'assigned_at'              => $now,
                        'updated_at'               => $now,
                    ]);
                }
            }

            if (
                $this->studentDashboardService->hasActiveStudentRole($studentId) &&
                Schema::hasTable('profile') &&
                Schema::hasColumn('profile', 'current_semester')
            ) {
                $profileId = DB::table('user_account')
                    ->where('id', $studentId)
                    ->value('profile_id');

                if ($profileId) {
                    $updateProfile = ['current_semester' => $currentSemester];
                    if (Schema::hasColumn('profile', 'updated_at')) {
                        $updateProfile['updated_at'] = $now;
                    }
                    DB::table('profile')
                        ->where('id', $profileId)
                        ->update($updateProfile);
                }
            }
        });

        return [
            'status' => 201,
            'body'   => [
                'ok'                     => true,
                'show_enrollment_module' => false,
                'period_id'              => $periodId,
                'current_semester'       => $currentSemester,
                'message'                => StudentMessages::enrollmentSuccess($currentSemester),
            ],
        ];
    }

    // ────────────────────────────────────────────────────────────
    // Helpers privados
    // ────────────────────────────────────────────────────────────

    private function offerError(int $status, string $message): array
    {
        return [
            'status' => $status,
            'body'   => [
                'ok'                     => false,
                'has_active_period'      => false,
                'period_available'       => false,
                'show_enrollment_module' => false,
                'can_enroll'             => false,
                'message'                => $message,
                'semesters'              => [],
            ],
        ];
    }

    private function enrollError(int $status, string $message): array
    {
        return [
            'status' => $status,
            'body'   => [
                'ok'      => false,
                'message' => $message,
            ],
        ];
    }

    private function resolveCareerId(int $userId): int
    {
        $profileId = DB::table('user_account')
            ->where('id', $userId)
            ->value('profile_id');

        if (! $profileId) {
            return 0;
        }

        return (int) (DB::table('profile')
            ->where('id', $profileId)
            ->value('career_id') ?? 0);
    }

    private function isPeriodFinishedForCareer(int $careerId, int $periodId): bool
    {
        if (! Schema::hasTable('career_academic_period')) {
            return false;
        }

        $pivot = DB::table('career_academic_period')
            ->where('career_id', $careerId)
            ->where('academic_period_id', $periodId)
            ->first();

        return $pivot !== null && strtoupper((string) $pivot->status) === 'FINISHED';
    }

    private function isStudentAlreadyEnrolledInPeriod(int $studentId, int $periodId): bool
    {
        if (! Schema::hasTable('section_enrollment')) {
            return false;
        }

        return DB::table('section_enrollment')
            ->where('student_id', $studentId)
            ->where('period_id', $periodId)
            ->whereNotIn('status', ['Rejected', 'Withdrawn'])
            ->exists();
    }

    private function buildSemestersOffer(int $careerId, int $periodId): array
    {
        $sections = DB::table('section as sec')
            ->join('subject as sub', 'sec.subject_id', '=', 'sub.id')
            ->leftJoin('user_account as ua', 'sec.teacher_id', '=', 'ua.id')
            ->leftJoin('profile as tp', 'ua.profile_id', '=', 'tp.id')
            ->where('sub.career_id', $careerId)
            ->where('sec.period_id', $periodId)
            ->where('sec.status', 'Active')
            ->orderBy('sub.semester')
            ->orderBy('sub.subject_name')
            ->orderBy('sec.section_name')
            ->select([
                'sec.id as section_id',
                'sec.section_name',
                'sec.day_of_week',
                'sec.start_time',
                'sec.end_time',
                'sec.classroom',
                'sec.teacher_id',
                'sub.id as subject_id',
                'sub.subject_name',
                'sub.subject_code',
                'sub.semester',
                'sub.credit_units',
                'tp.first_name as teacher_first_name',
                'tp.last_name as teacher_last_name',
                'ua.username as teacher_username',
            ])
            ->get();

        $groupedBySemester = [];

        foreach ($sections as $row) {
            $sem   = (int) ($row->semester ?? 1);
            $secId = (int) $row->section_id;

            $slots = $this->resolveScheduleSlots($row);

            $teacherName = trim(implode(' ', array_filter([
                $row->teacher_first_name ?? null,
                $row->teacher_last_name ?? null,
            ])));
            if ($teacherName === '') {
                $teacherName = $row->teacher_id
                    ? (string) ($row->teacher_username ?? ('Docente #' . $row->teacher_id))
                    : 'Por asignar';
            }

            if (! isset($groupedBySemester[$sem])) {
                $groupedBySemester[$sem] = [
                    'semester' => $sem,
                    'label'    => "Semestre {$sem}",
                    'subjects' => [],
                ];
            }

            $subId = (int) $row->subject_id;
            if (! isset($groupedBySemester[$sem]['subjects'][$subId])) {
                $groupedBySemester[$sem]['subjects'][$subId] = [
                    'subject_id'   => $subId,
                    'subject_name' => (string) $row->subject_name,
                    'subject_code' => (string) ($row->subject_code ?? ''),
                    'semester'     => $sem,
                    'credit_units' => (int) ($row->credit_units ?? 3),
                    'sections'     => [],
                ];
            }

            $groupedBySemester[$sem]['subjects'][$subId]['sections'][] = [
                'section_id'     => $secId,
                'section_name'   => (string) $row->section_name,
                'teacher_id'     => $row->teacher_id ? (int) $row->teacher_id : null,
                'teacher_name'   => $teacherName,
                'classroom'      => (string) ($row->classroom ?? 'Aula 01'),
                'schedule_slots' => $slots,
                'is_enrolled'    => false,
            ];
        }

        ksort($groupedBySemester);

        return array_values(array_map(function ($g) {
            $g['subjects'] = array_values($g['subjects']);
            return $g;
        }, $groupedBySemester));
    }

    private function resolveScheduleSlots(object $row): array
    {
        if (Schema::hasTable('section_schedule')) {
            $slots = DB::table('section_schedule')
                ->where('section_id', (int) $row->section_id)
                ->orderBy('start_time')
                ->get()
                ->map(fn ($sl) => [
                    'day_of_week' => (string) $sl->day_of_week,
                    'start_time'  => (string) $sl->start_time,
                    'end_time'    => (string) $sl->end_time,
                    'classroom'   => (string) ($sl->classroom ?? $row->classroom ?? 'Aula 01'),
                ])
                ->values()
                ->all();

            if (! empty($slots)) {
                return $slots;
            }
        }

        if ($row->day_of_week && $row->start_time && $row->end_time) {
            return [[
                'day_of_week' => (string) $row->day_of_week,
                'start_time'  => (string) $row->start_time,
                'end_time'    => (string) $row->end_time,
                'classroom'   => (string) ($row->classroom ?? 'Aula 01'),
            ]];
        }

        return [];
    }

    private function loadValidSections(array $sectionIds, int $careerId, int $periodId)
    {
        return DB::table('section as sec')
            ->join('subject as sub', 'sec.subject_id', '=', 'sub.id')
            ->whereIn('sec.id', $sectionIds)
            ->where('sub.career_id', $careerId)
            ->where('sec.period_id', $periodId)
            ->where('sec.status', 'Active')
            ->select([
                'sec.id',
                'sec.subject_id',
                'sec.section_name',
                'sec.day_of_week',
                'sec.start_time',
                'sec.end_time',
                'sub.subject_name',
                'sub.semester',
            ])
            ->get();
    }

    /**
     * Devuelve el primer conflicto de horario como mensaje, o null si no hay.
     */
    private function detectScheduleConflict($rows): ?string
    {
        $slotCollection = [];

        foreach ($rows as $r) {
            $slots = Schema::hasTable('section_schedule')
                ? DB::table('section_schedule')->where('section_id', (int) $r->id)->get()
                : collect();

            if ($slots->isNotEmpty()) {
                foreach ($slots as $sl) {
                    $slotCollection[] = [
                        'day'     => (string) $sl->day_of_week,
                        'start'   => (string) $sl->start_time,
                        'end'     => (string) $sl->end_time,
                        'subject' => (string) $r->subject_name,
                    ];
                }
            } elseif ($r->day_of_week && $r->start_time && $r->end_time) {
                $slotCollection[] = [
                    'day'     => (string) $r->day_of_week,
                    'start'   => (string) $r->start_time,
                    'end'     => (string) $r->end_time,
                    'subject' => (string) $r->subject_name,
                ];
            }
        }

        for ($i = 0; $i < count($slotCollection); $i++) {
            for ($j = $i + 1; $j < count($slotCollection); $j++) {
                $a = $slotCollection[$i];
                $b = $slotCollection[$j];
                if ($a['day'] === $b['day'] && $a['start'] < $b['end'] && $b['start'] < $a['end']) {
                    return StudentMessages::scheduleConflict($a['subject'], $b['subject'], $a['day']);
                }
            }
        }

        return null;
    }

    private function resolveCurrentSemester($rows, int $studentId): int
    {
        $enrolledSemesters = $rows->pluck('semester')
            ->filter(fn ($sem) => is_numeric($sem) && (int) $sem > 0)
            ->map(fn ($sem) => (int) $sem);

        if ($enrolledSemesters->isNotEmpty()) {
            return (int) $enrolledSemesters->min();
        }

        $profileId = DB::table('user_account')
            ->where('id', $studentId)
            ->value('profile_id');

        return (int) (DB::table('profile')
            ->where('id', $profileId)
            ->value('current_semester') ?? 1);
    }
}