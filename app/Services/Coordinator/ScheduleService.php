<?php

namespace App\Services\Coordinator;

use App\DAO\Contracts\ClassSessionDAOInterface;
use App\DAO\Contracts\SectionDAOInterface;
use App\DAO\Contracts\SectionScheduleDAOInterface;
use App\Support\Coordinator\ScheduleSlotHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ScheduleService
{
    public function __construct(
        private readonly SectionDAOInterface $sectionDAO,
        private readonly SectionScheduleDAOInterface $scheduleDAO,
        private readonly ClassSessionDAOInterface $sessionDAO,
    ) {}

    public function slotsForSection(int $sectionId, object $fallbackRow): array
    {
        $rows = $this->scheduleDAO->slotsBySection($sectionId);

        if ($rows->isNotEmpty()) {
            $hasClassroom = Schema::hasColumn('section_schedule', 'classroom');

            $slots = $rows->map(fn ($r) => [
                'day_of_week' => (string) $r->day_of_week,
                'start_time'  => ScheduleSlotHelper::normalizeTime((string) $r->start_time),
                'end_time'    => ScheduleSlotHelper::normalizeTime((string) $r->end_time),
                'classroom'   => (string) (
                    ($hasClassroom ? ($r->classroom ?? null) : null)
                    ?? ($fallbackRow->classroom ?? 'Aula 01')
                ),
            ])->all();

            usort($slots, fn ($a, $b) =>
                (ScheduleSlotHelper::dayOrderIndex($a['day_of_week']) <=> ScheduleSlotHelper::dayOrderIndex($b['day_of_week']))
                ?: strcmp($a['start_time'], $b['start_time'])
            );

            return $slots;
        }

        return [[
            'day_of_week' => (string) ($fallbackRow->day_of_week ?? 'Monday'),
            'start_time'  => ScheduleSlotHelper::normalizeTime((string) ($fallbackRow->start_time ?? '07:00:00')),
            'end_time'    => ScheduleSlotHelper::normalizeTime((string) ($fallbackRow->end_time ?? '07:45:00')),
            'classroom'   => (string) ($fallbackRow->classroom ?? 'Aula 01'),
        ]];
    }

    /**
     * @return array<int, string>
     */
    public function findConflicts(
        int $periodId,
        ?int $teacherId,
        string $sectionName,
        string $classroom,
        array $proposedSlots,
        ?int $ignoreSectionId = null
    ): array {
        $conflicts = [];

        $existingSections = DB::table('section as sec')
            ->leftJoin('subject as sub', 'sec.subject_id', '=', 'sub.id')
            ->leftJoin('user_account as ua', 'sec.teacher_id', '=', 'ua.id')
            ->leftJoin('profile as p', 'ua.profile_id', '=', 'p.id')
            ->where('sec.period_id', $periodId)
            ->where('sec.status', 'Active')
            ->when($ignoreSectionId !== null, fn ($q) => $q->where('sec.id', '!=', $ignoreSectionId))
            ->select([
                'sec.id', 'sec.section_name', 'sec.teacher_id',
                'sec.day_of_week', 'sec.start_time', 'sec.end_time', 'sec.classroom',
                'sub.subject_name',
                'p.first_name', 'p.last_name', 'ua.username',
            ])
            ->get();

        $normSectionName = strtoupper(trim($sectionName));
        $normClassroom   = strtolower(trim($classroom));

        foreach ($existingSections as $existing) {
            $existingSlots = $this->slotsForSection((int) $existing->id, $existing);
            $existingTeacherName = trim(implode(' ', array_filter([
                $existing->first_name ?? null,
                $existing->last_name ?? null,
            ]))) ?: (string) ($existing->username ?? ('Docente #' . $existing->teacher_id));

            $existingSubName = (string) ($existing->subject_name ?? 'Materia');
            $existingSecName = strtoupper(trim((string) ($existing->section_name ?? '')));
            $existingClass   = strtolower(trim((string) ($existing->classroom ?? '')));

            foreach ($proposedSlots as $pSlot) {
                $pDay   = $pSlot['day_of_week'];
                $pStart = $pSlot['start_time'];
                $pEnd   = $pSlot['end_time'];
                $pClass = strtolower(trim((string) ($pSlot['classroom'] ?? $normClassroom)));

                foreach ($existingSlots as $eSlot) {
                    if ($eSlot['day_of_week'] !== $pDay) {
                        continue;
                    }
                    if (!ScheduleSlotHelper::rangesOverlap($pStart, $pEnd, $eSlot['start_time'], $eSlot['end_time'])) {
                        continue;
                    }

                    $dayTag   = ScheduleSlotHelper::DAY_LABELS[$pDay] ?? $pDay;
                    $rangeTag = substr($eSlot['start_time'], 0, 5) . '-' . substr($eSlot['end_time'], 0, 5);
                    $eClass   = strtolower(trim((string) ($eSlot['classroom'] ?? $existingClass)));

                    if ($teacherId !== null && (int) $existing->teacher_id === $teacherId) {
                        $conflicts[] = "Choque de profesor ({$existingTeacherName}): ya tiene asignada {$existingSubName} ({$existingSecName}) el {$dayTag} en {$rangeTag}.";
                    }

                    if ($normSectionName !== '' && $existingSecName === $normSectionName) {
                        $conflicts[] = "Choque de sección ({$existingSecName}): ya existe {$existingSubName} el {$dayTag} en {$rangeTag}.";
                    }

                    if ($pClass !== '' && $eClass !== '' && $pClass === $eClass) {
                        $conflicts[] = "Choque de aula ({$eSlot['classroom']}): ocupada por {$existingSubName} ({$existingSecName}) el {$dayTag} en {$rangeTag}.";
                    }
                }
            }
        }

        return array_values(array_unique($conflicts));
    }

    public function resolveOrCreateSessionForSection(object $section, int $periodId, int $openedById = 0): ?int
    {
        if (!Schema::hasTable('class_session')) {
            return null;
        }

        $existing = $this->sessionDAO->findTodayBySectionAndPeriod((int) $section->id, $periodId);
        if ($existing) {
            return (int) $existing->id;
        }

        if ($openedById <= 0) {
            $openedById = (int) ($section->teacher_id ?? 0);
        }

        $payload = [
            'section_id'   => (int) $section->id,
            'period_id'    => $periodId,
            'session_date' => now()->toDateString(),
            'status'       => 'Open',
            'opened_by_id' => $openedById,
        ];

        if (Schema::hasColumn('class_session', 'start_time')) {
            $payload['start_time'] = ScheduleSlotHelper::normalizeTime((string) ($section->start_time ?? '07:00:00'));
        }
        if (Schema::hasColumn('class_session', 'end_time')) {
            $payload['end_time'] = ScheduleSlotHelper::normalizeTime((string) ($section->end_time ?? '07:45:00'));
        }
        if (Schema::hasColumn('class_session', 'created_at')) {
            $payload['created_at'] = now();
        }
        if (Schema::hasColumn('class_session', 'updated_at')) {
            $payload['updated_at'] = now();
        }

        return $this->sessionDAO->createSession($payload) ?: null;
    }

    public function buildAvailability(int $careerId, array $validated, int $periodId): array
{
    $dayOfWeek   = (string) $validated['day_of_week'];
    $stepMinutes = (int) ($validated['slot_minutes'] ?? 60);
    $teacherId   = isset($validated['teacher_id']) && (int) $validated['teacher_id'] > 0 ? (int) $validated['teacher_id'] : null;
    $sectionId   = isset($validated['section_id']) && (int) $validated['section_id'] > 0 ? (int) $validated['section_id'] : null;
    $sectionName = strtoupper(trim((string) ($validated['section_name'] ?? '')));
    $classroom   = strtolower(trim((string) ($validated['classroom'] ?? '')));

    $sections = $this->sectionDAO->sectionsWithDetailsByPeriod($periodId, [$careerId]);

    // Eventos por día
    $events = [];

    foreach ($sections as $sec) {
        $slots = $this->slotsForSection((int) $sec->id, $sec);
        $teacherName = trim(implode(' ', array_filter([
            $sec->first_name ?? null,
            $sec->last_name ?? null,
        ]))) ?: (string) ($sec->username ?? ('Docente #' . $sec->teacher_id));

        foreach ($slots as $slot) {
            if ((string) $slot['day_of_week'] !== $dayOfWeek) {
                continue;
            }

            $events[] = [
                'section_id'   => (int) $sec->id,
                'section_name' => (string) ($sec->section_name ?? ''),
                'subject_id'   => (int) ($sec->subject_id ?? 0),
                'subject_name' => (string) ($sec->subject_name ?? 'Materia'),
                'semester'     => (int) ($sec->semester ?? 1),
                'career_id'    => (int) ($sec->subject_career_id ?? 0),
                'teacher_id'   => $sec->teacher_id !== null ? (int) $sec->teacher_id : null,
                'teacher_name' => $teacherName,
                'classroom'    => (string) ($slot['classroom'] ?? ($sec->classroom ?? 'Aula 01')),
                'day_of_week'  => $dayOfWeek,
                'start_time'   => ScheduleSlotHelper::normalizeTime((string) $slot['start_time']),
                'end_time'     => ScheduleSlotHelper::normalizeTime((string) $slot['end_time']),
                'label'        => substr(ScheduleSlotHelper::normalizeTime((string) $slot['start_time']), 0, 5)
                    . ' - ' . substr(ScheduleSlotHelper::normalizeTime((string) $slot['end_time']), 0, 5),
            ];
        }
    }

    $timeSlots = [];
    $startMinutes = 7 * 60;
    $endLimitMinutes = 21 * 60;

    for ($cur = $startMinutes; ($cur + $stepMinutes) <= $endLimitMinutes; $cur += $stepMinutes) {
        $nxt = $cur + $stepMinutes;
        $slotStart = sprintf('%02d:%02d:00', intdiv($cur, 60), $cur % 60);
        $slotEnd   = sprintf('%02d:%02d:00', intdiv($nxt, 60), $nxt % 60);

        $sessionBusy = [];    // misma sesión (section_name)
        $teacherBusy = [];    // mismo profesor (teacher_id)
        $classroomBusy = [];  // misma aula (classroom)

        foreach ($events as $ev) {
            if (!ScheduleSlotHelper::rangesOverlap($slotStart, $slotEnd, $ev['start_time'], $ev['end_time'])) {
                continue;
            }

            // Sesión: mismo section_name (excluyendo la sección actual si estamos editando)
            if ($sectionName !== '') {
                $evSectionName = strtoupper(trim((string) ($ev['section_name'] ?? '')));
                if ($evSectionName === $sectionName && ($sectionId === null || $ev['section_id'] !== $sectionId)) {
                    $sessionBusy[] = $ev;
                }
            }

            // Profesor: mismo teacher_id
            if ($teacherId !== null && $ev['teacher_id'] !== null && $ev['teacher_id'] === $teacherId) {
                if ($sectionId === null || $ev['section_id'] !== $sectionId) {
                    $teacherBusy[] = $ev;
                }
            }

            // Aula: mismo classroom (case-insensitive)
            if ($classroom !== '') {
                $evClass = strtolower(trim((string) ($ev['classroom'] ?? '')));
                if ($evClass !== '' && $evClass === $classroom) {
                    if ($sectionId === null || $ev['section_id'] !== $sectionId) {
                        $classroomBusy[] = $ev;
                    }
                }
            }
        }

        $isOccupied = !empty($sessionBusy) || !empty($teacherBusy) || !empty($classroomBusy);

        $timeSlots[] = [
            'start_time'           => $slotStart,
            'end_time'             => $slotEnd,
            'label'                => substr($slotStart, 0, 5) . ' - ' . substr($slotEnd, 0, 5),
            'status'               => $isOccupied ? 'occupied' : 'available',
            'color'                => $isOccupied ? 'occupied' : 'green',
            'available'            => !$isOccupied,

            // NUEVO: desglose explícito
            'session_busy'         => !empty($sessionBusy),
            'session_conflicts'    => $sessionBusy,

            'teacher_busy'         => !empty($teacherBusy),
            'teacher_conflicts'    => $teacherBusy,

            'classroom_busy'       => !empty($classroomBusy),
            'classroom_conflicts'  => $classroomBusy,

            // Retrocompatibilidad
            'occupied_by'          => array_values(array_filter([
                !empty($sessionBusy) ? 'sesión' : null,
                !empty($teacherBusy) ? 'profesor' : null,
                !empty($classroomBusy) ? 'aula' : null,
            ])),
            'occupied_details'     => array_merge($sessionBusy, $teacherBusy, $classroomBusy),
        ];
    }

    return [
        'ok'                 => true,
        'day_of_week'        => $dayOfWeek,
        'teacher_id'         => $teacherId,
        'teacher_busy_slots' => array_values(array_filter(
            $events,
            fn ($ev) => $teacherId !== null && $ev['teacher_id'] === $teacherId
        )),
        'teacher_has_busy'   => $teacherId !== null && count(array_filter(
            $events,
            fn ($ev) => $ev['teacher_id'] === $teacherId
        )) > 0,
        'slots'              => $timeSlots,
    ];
}
}