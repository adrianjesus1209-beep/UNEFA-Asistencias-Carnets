<?php

namespace App\Services\Coordinator;

use App\DAO\Contracts\AcademicPeriodDAOInterface;
use App\DAO\Contracts\ClassSessionDAOInterface;
use App\DAO\Contracts\SectionDAOInterface;
use App\DAO\Contracts\SectionEnrollmentDAOInterface;
use App\DAO\Contracts\SectionScheduleDAOInterface;
use App\DAO\Contracts\SubjectDAOInterface;
use App\DAO\Contracts\TeacherSubjectDAOInterface;
use App\DAO\Contracts\UserAccountDAOInterface;
use App\Support\Coordinator\CoordinatorMessages;
use App\Support\Coordinator\ScheduleSlotHelper;
use Illuminate\Support\Facades\DB;

class SectionService
{
    public function __construct(
        private readonly SectionDAOInterface $sectionDAO,
        private readonly SectionScheduleDAOInterface $scheduleDAO,
        private readonly ClassSessionDAOInterface $sessionDAO,
        private readonly SectionEnrollmentDAOInterface $enrollmentDAO,
        private readonly SubjectDAOInterface $subjectDAO,
        private readonly TeacherSubjectDAOInterface $teacherSubjectDAO,
        private readonly UserAccountDAOInterface $userAccountDAO,
        private readonly AcademicPeriodDAOInterface $periodDAO,
        private readonly ScheduleService $scheduleService,
    ) {}

    public function storeOrUpdate(int $careerId, array $data, int $actorId, array $careerIds): array
    {
        $subject = $this->subjectDAO->findById((int) $data['subject_id']);
        if ($subject === null) {
            return $this->fail(CoordinatorMessages::SUBJECT_NOT_FOUND, 404);
        }
        if ((int) $subject->career_id !== $careerId) {
            return $this->fail(CoordinatorMessages::SUBJECT_BELONGS_TO_CAREER, 403);
        }

        $subjectSemester = (int) ($subject->semester ?? 1);
        if ($subjectSemester > 8) {
            return $this->fail(CoordinatorMessages::SECTION_IN_INTERNSHIP);
        }

        if (isset($data['semester']) && (int) $data['semester'] !== $subjectSemester) {
            return $this->fail(
                "La materia \"{$subject->subject_name}\" pertenece al Semestre {$subjectSemester} " .
                "y no puede inscribirse en el Semestre " . (int) $data['semester'] . '.'
            );
        }

        $period = $this->periodDAO->active();
        if ($period === null) {
            return $this->fail(CoordinatorMessages::NO_ACTIVE_PERIOD);
        }

        $sectionName = strtoupper(trim((string) ($data['section_name'] ?? '')));

        if ($sectionName !== '' && empty($data['section_id'])) {
            $exists = $this->sectionDAO->existsActiveByNameAndSubject(
                (int) $period->id, $sectionName, (int) $subject->id
            );
            if ($exists) {
                return $this->fail(sprintf(CoordinatorMessages::SECTION_DUPLICATE, $sectionName));
            }
        }

        $existingSection = null;
        if (!empty($data['section_id'])) {
            $existingSection = $this->sectionDAO->findInCareers((int) $data['section_id'], $careerIds);
            if ($existingSection === null) {
                return $this->fail(CoordinatorMessages::SECTION_NOT_FOUND, 404);
            }
        }

        $teacherId = $this->resolveTeacherId($data, $existingSection);
        if ($teacherId === null && $existingSection === null) {
            return $this->fail(CoordinatorMessages::TEACHER_REQUIRED_FIRST);
        }
        if ($teacherId !== null) {
            $teacherCheck = $this->validateTeacher($teacherId);
            if ($teacherCheck !== null) {
                return $teacherCheck;
            }
        }

        $sectionCode = strtoupper(trim((string) ($data['section_name'] ?? ($existingSection->section_name ?? ''))));
        if ($sectionCode === '') {
            return $this->fail(CoordinatorMessages::SECTION_NAME_REQUIRED);
        }

        $classroom = trim((string) ($data['classroom'] ?? ($existingSection->classroom ?? 'Aula 01'))) ?: 'Aula 01';

        $slotsResult = $this->buildSlots($data, $classroom);
        if (isset($slotsResult['error'])) {
            return $this->fail($slotsResult['error']);
        }
        $slots = $slotsResult['slots'];

        $overlapErrors = ScheduleSlotHelper::findInternalOverlap($slots);
        if (!empty($overlapErrors)) {
            return $this->fail($overlapErrors[0]);
        }

        $compareName = ($existingSection && strtoupper((string) $existingSection->section_name) === $sectionCode)
            ? '' : $sectionCode;
        $compareClass = ($existingSection && strtolower(trim((string) $existingSection->classroom)) === strtolower(trim($classroom)))
            ? '' : $classroom;

        $conflicts = $this->scheduleService->findConflicts(
            periodId: (int) $period->id,
            teacherId: $teacherId,
            sectionName: $compareName,
            classroom: $compareClass,
            proposedSlots: $slots,
            ignoreSectionId: $existingSection ? (int) $existingSection->id : null
        );

        if (!empty($conflicts)) {
            return [
                'ok'        => false,
                'message'   => $conflicts[0],
                'conflicts' => $conflicts,
                'status'    => 422,
            ];
        }

        $primarySlot = $slots[0];
        $sectionId = DB::transaction(function () use (
            $existingSection, $subject, $teacherId, $period, $sectionCode,
            $primarySlot, $data, $classroom, $slots
        ) {
            if ($existingSection) {
                $id = (int) $existingSection->id;
                $this->sectionDAO->updateById($id, [
                    'subject_id'        => (int) $subject->id,
                    'teacher_id'        => $teacherId,
                    'section_name'      => $sectionCode,
                    'day_of_week'       => $primarySlot['day_of_week'],
                    'start_time'        => $primarySlot['start_time'],
                    'end_time'          => $primarySlot['end_time'],
                    'tolerance_minutes' => (int) ($data['tolerance_minutes'] ?? ($existingSection->tolerance_minutes ?? 15)),
                    'classroom'         => $classroom,
                    'status'            => 'Active',
                ]);
            } else {
                $id = $this->sectionDAO->createReturningId([
                    'subject_id'        => (int) $subject->id,
                    'teacher_id'        => $teacherId,
                    'period_id'         => (int) $period->id,
                    'section_name'      => $sectionCode,
                    'day_of_week'       => $primarySlot['day_of_week'],
                    'start_time'        => $primarySlot['start_time'],
                    'end_time'          => $primarySlot['end_time'],
                    'tolerance_minutes' => (int) ($data['tolerance_minutes'] ?? 15),
                    'classroom'         => $classroom,
                    'status'            => 'Active',
                ]);
            }

            $this->scheduleDAO->replaceSlots($id, $slots);
            return $id;
        });

        if ($teacherId !== null) {
            $this->teacherSubjectDAO->assignTeacherToSubject($teacherId, (int) $subject->id, $actorId);
        }

        return [
            'ok'             => true,
            'message'        => sprintf(CoordinatorMessages::SCHEDULE_SAVED, $sectionCode, count($slots)),
            'schedule_slots' => $slots,
            'schedules'      => $slots,
            'data'           => [
                'id'             => (string) $sectionId,
                'name'           => $sectionCode,
                'subject_id'     => (string) $subject->id,
                'semester'       => $subjectSemester,
                'teacher_id'     => $teacherId,
                'classroom'      => $classroom,
                'schedule_slots' => $slots,
                'schedules'      => $slots,
            ],
            'status'         => 201,
        ];
    }

    public function updateClassroom(int $sectionId, string $classroom, int $careerId, array $careerIds): array
    {
        $sectionRow = $this->sectionDAO->findInCareers($sectionId, $careerIds);
        if ($sectionRow === null) {
            return $this->fail(CoordinatorMessages::SECTION_NOT_FOUND, 404);
        }

        $classroom = trim($classroom);
        if ($classroom === '') {
            return $this->fail(CoordinatorMessages::CLASSROOM_REQUIRED);
        }

        $activePeriod = $this->periodDAO->active();
        if ($activePeriod) {
            $slots = $this->scheduleService->slotsForSection($sectionId, $sectionRow);
            $conflicts = $this->scheduleService->findConflicts(
                periodId: (int) $activePeriod->id,
                teacherId: null,
                sectionName: '',
                classroom: $classroom,
                proposedSlots: $slots,
                ignoreSectionId: $sectionId
            );
            $classroomConflicts = array_values(array_filter(
                $conflicts,
                fn ($msg) => str_starts_with($msg, 'Choque de aula')
            ));
            if (!empty($classroomConflicts)) {
                return [
                    'ok'        => false,
                    'message'   => $classroomConflicts[0],
                    'conflicts' => $classroomConflicts,
                    'status'    => 422,
                ];
            }
        }

        $this->sectionDAO->updateById($sectionId, ['classroom' => $classroom]);
        $this->scheduleDAO->updateClassroomBySection($sectionId, $classroom);

        return [
            'ok'         => true,
            'reset_form' => true,
            'message'    => sprintf(CoordinatorMessages::CLASSROOM_UPDATED, $classroom),
            'data'       => ['id' => (string) $sectionId, 'classroom' => $classroom],
            'status'     => 200,
        ];
    }

    public function destroy(int $sectionId, array $careerIds): array
    {
        $sectionRow = $this->sectionDAO->findInCareers($sectionId, $careerIds);
        if ($sectionRow === null) {
            return $this->fail(CoordinatorMessages::SECTION_NOT_FOUND, 404);
        }

        $sectionName = (string) ($sectionRow->section_name ?? ('#' . $sectionId));
        $teacherId = isset($sectionRow->teacher_id) && $sectionRow->teacher_id !== null ? (int) $sectionRow->teacher_id : null;
        $subjectId = isset($sectionRow->subject_id) && $sectionRow->subject_id !== null ? (int) $sectionRow->subject_id : null;

        DB::transaction(function () use ($sectionId) {
            $this->scheduleDAO->deleteBySection($sectionId);
            $this->enrollmentDAO->deleteBySection($sectionId);
            $this->sessionDAO->deleteBySection($sectionId);
            $this->sectionDAO->deleteById($sectionId);
        });

        if ($teacherId !== null && $subjectId !== null) {
            $this->teacherSubjectDAO->cleanupIfOrphan($teacherId, $subjectId);
        }

        return [
            'ok'                 => true,
            'reset_form'         => true,
            'message'            => sprintf(CoordinatorMessages::SECTION_DELETED, $sectionName),
            'section_id'         => $sectionId,
            'removed_teacher_id' => $teacherId,
            'subject_id'         => $subjectId,
            'status'             => 200,
        ];
    }

    public function clearSchedule(int $sectionId, array $careerIds): array
    {
        $sectionRow = $this->sectionDAO->findInCareers($sectionId, $careerIds);
        if ($sectionRow === null) {
            return $this->fail(CoordinatorMessages::SECTION_NOT_FOUND, 404);
        }

        $this->scheduleDAO->deleteBySection($sectionId);
        $this->sectionDAO->clearScheduleFields($sectionId);

        return [
            'ok'         => true,
            'reset_form' => true,
            'message'    => CoordinatorMessages::SCHEDULE_CLEARED,
            'section_id' => $sectionId,
            'status'     => 200,
        ];
    }

    public function updateTeacher(int $sectionId, ?int $newTeacherId, int $actorId, int $careerId, array $careerIds): array
    {
        $sectionRow = $this->sectionDAO->findInCareers($sectionId, $careerIds);
        if ($sectionRow === null) {
            return $this->fail(CoordinatorMessages::SECTION_NOT_FOUND, 404);
        }

        $previousTeacherId = isset($sectionRow->teacher_id) && $sectionRow->teacher_id !== null
            ? (int) $sectionRow->teacher_id : null;
        $subjectId = isset($sectionRow->subject_id) && $sectionRow->subject_id !== null
            ? (int) $sectionRow->subject_id : null;

        if ($newTeacherId === null) {
            return $this->removeTeacher($sectionId, $sectionRow, $previousTeacherId, $subjectId, $careerId);
        }

        $teacherRow = $this->userAccountDAO->findById($newTeacherId);
        if ($teacherRow === null) {
            return $this->fail(CoordinatorMessages::TEACHER_NOT_FOUND, 404);
        }
        if (strtolower((string) ($teacherRow->status ?? 'active')) === 'inactive') {
            return $this->fail(CoordinatorMessages::TEACHER_INACTIVE);
        }

        $activePeriod = $this->periodDAO->active();
        if ($activePeriod) {
            $slots = $this->scheduleService->slotsForSection($sectionId, $sectionRow);
            $conflicts = $this->scheduleService->findConflicts(
                periodId: (int) $activePeriod->id,
                teacherId: $newTeacherId,
                sectionName: '',
                classroom: '',
                proposedSlots: $slots,
                ignoreSectionId: $sectionId
            );
            $teacherConflicts = array_values(array_filter(
                $conflicts,
                fn ($msg) => str_starts_with($msg, 'Choque de profesor')
            ));
            if (!empty($teacherConflicts)) {
                return [
                    'ok'        => false,
                    'message'   => $teacherConflicts[0],
                    'conflicts' => $teacherConflicts,
                    'status'    => 422,
                ];
            }
        }

        $this->sectionDAO->updateTeacher($sectionId, $newTeacherId);

        if ($previousTeacherId !== null && $previousTeacherId !== $newTeacherId && $subjectId !== null) {
            $this->teacherSubjectDAO->cleanupIfOrphan($previousTeacherId, $subjectId);
        }
        if ($subjectId !== null && $subjectId > 0) {
            $this->teacherSubjectDAO->assignTeacherToSubject($newTeacherId, $subjectId, $actorId);
        }

        return [
            'ok'         => true,
            'reset_form' => true,
            'message'    => CoordinatorMessages::TEACHER_UPDATED,
            'section_id' => $sectionId,
            'teacher_id' => $newTeacherId,
            'status'     => 200,
        ];
    }

    private function removeTeacher(int $sectionId, object $sectionRow, ?int $previousTeacherId, ?int $subjectId, int $careerId): array
    {
        try {
            $this->sectionDAO->updateTeacher($sectionId, null);

            if ($previousTeacherId !== null && $subjectId !== null) {
                $this->teacherSubjectDAO->cleanupIfOrphan($previousTeacherId, $subjectId);
            }

            return [
                'ok'         => true,
                'reset_form' => true,
                'message'    => CoordinatorMessages::TEACHER_REMOVED,
                'section_id' => $sectionId,
                'teacher_id' => null,
                'status'     => 200,
            ];
        } catch (\Illuminate\Database\QueryException $e) {
            // teacher_id es NOT NULL → buscar reemplazo
            $currentTeacherId = isset($sectionRow->teacher_id) ? (int) $sectionRow->teacher_id : 0;
            $replacementId = $this->findReplacementTeacher($sectionRow, $careerId, $currentTeacherId);

            if ($replacementId !== null) {
                $this->sectionDAO->updateTeacher($sectionId, $replacementId);
                if ($previousTeacherId !== null && $subjectId !== null) {
                    $this->teacherSubjectDAO->cleanupIfOrphan($previousTeacherId, $subjectId);
                }
                if ($subjectId !== null) {
                    $this->teacherSubjectDAO->assignTeacherToSubject($replacementId, $subjectId, 0);
                }

                return [
                    'ok'         => true,
                    'reset_form' => true,
                    'message'    => 'La columna teacher_id en BD no admite NULL; se reasignó a otro profesor activo sin choque de horario.',
                    'section_id' => $sectionId,
                    'teacher_id' => $replacementId,
                    'status'     => 200,
                ];
            }

            return [
                'ok'      => false,
                'message' => 'No se puede dejar sin profesor la sección porque section.teacher_id es NOT NULL en la BD y no hay otro profesor disponible sin choque.',
                'status'  => 422,
            ];
        }
    }

    private function findReplacementTeacher(object $sectionRow, int $careerId, int $excludeTeacherId): ?int
    {
        $periodId = (int) ($sectionRow->period_id ?? ($this->periodDAO->active()?->id ?? 1));
        $slots = $this->scheduleService->slotsForSection((int) $sectionRow->id, $sectionRow);

        $candidates = $this->userAccountDAO->teachersByCareer($careerId);

        foreach ($candidates as $cand) {
            $candId = (int) $cand->id;
            $isActive = (int) ($cand->is_active ?? 1) === 1
                && !in_array(strtolower((string) ($cand->status ?? 'active')), ['inactive', 'suspended'], true);

            if ($candId === $excludeTeacherId || !$isActive) {
                continue;
            }

            $conflicts = array_values(array_filter(
                $this->scheduleService->findConflicts(
                    periodId: $periodId,
                    teacherId: $candId,
                    sectionName: '',
                    classroom: '',
                    proposedSlots: $slots,
                    ignoreSectionId: (int) $sectionRow->id
                ),
                fn ($msg) => str_starts_with($msg, 'Choque de profesor')
            ));

            if (empty($conflicts)) {
                return $candId;
            }
        }

        return null;
    }

    private function resolveTeacherId(array $data, ?object $existingSection): ?int
    {
        if (isset($data['teacher_id']) && (int) $data['teacher_id'] > 0) {
            return (int) $data['teacher_id'];
        }
        if ($existingSection && !empty($existingSection->teacher_id)) {
            return (int) $existingSection->teacher_id;
        }
        return null;
    }

    private function validateTeacher(int $teacherId): ?array
    {
        $teacher = $this->userAccountDAO->findById($teacherId);
        if ($teacher === null) {
            return $this->fail(CoordinatorMessages::TEACHER_NOT_FOUND, 404);
        }
        if (strtolower((string) ($teacher->status ?? 'active')) === 'inactive') {
            return $this->fail(CoordinatorMessages::TEACHER_INACTIVE);
        }
        return null;
    }

    private function buildSlots(array $data, string $classroom): array
    {
        $slots = [];
        $source = $data['schedule_slots'] ?? [];

        if (!empty($source) && is_array($source)) {
            foreach ($source as $slot) {
                if (!is_array($slot) || empty($slot['day_of_week']) || empty($slot['start_time']) || empty($slot['end_time'])) {
                    continue;
                }
                $s = ScheduleSlotHelper::normalizeTime((string) $slot['start_time']);
                $e = ScheduleSlotHelper::normalizeTime((string) $slot['end_time']);
                if ($s >= $e) {
                    return ['error' => CoordinatorMessages::TIME_END_BEFORE_START];
                }
                $slots[] = [
                    'day_of_week' => (string) $slot['day_of_week'],
                    'start_time'  => $s,
                    'end_time'    => $e,
                    'classroom'   => trim((string) ($slot['classroom'] ?? $classroom)) ?: $classroom,
                ];
            }
        }

        if (empty($slots)) {
            $s = ScheduleSlotHelper::normalizeTime((string) ($data['start_time'] ?? '07:00:00'));
            $e = ScheduleSlotHelper::normalizeTime((string) ($data['end_time'] ?? '07:45:00'));
            if ($s >= $e) {
                return ['error' => CoordinatorMessages::TIME_END_BEFORE_START];
            }
            $slots[] = [
                'day_of_week' => (string) ($data['day_of_week'] ?? 'Monday'),
                'start_time'  => $s,
                'end_time'    => $e,
                'classroom'   => $classroom,
            ];
        }

        return ['slots' => $slots];
    }

    private function fail(string $message, int $status = 422): array
    {
        return ['ok' => false, 'message' => $message, 'status' => $status];
    }

    public function storeBatch(int $careerId, array $data, int $actorId, array $careerIds): array
{
    $period = $this->periodDAO->active();
    if ($period === null) {
        return $this->fail('No hay un período académico activo.');
    }

    $sectionName = strtoupper(trim((string) $data['section_name']));
    if ($sectionName === '') {
        return $this->fail('Debes indicar el nombre de la sesión.');
    }

    $subjects = $data['subjects'] ?? [];
    if (empty($subjects)) {
        return $this->fail('Debes agregar al menos una materia.');
    }

    // 1) Validar todas las materias y sus horarios ANTES de insertar nada
    $validatedSubjects = [];
    foreach ($subjects as $idx => $subj) {
        $subject = $this->subjectDAO->findById((int) $subj['subject_id']);
        if ($subject === null) {
            return $this->fail("La materia #{$subj['subject_id']} no existe.", 404);
        }
        if ((int) $subject->career_id !== $careerId) {
            return $this->fail("La materia {$subject->subject_name} no pertenece a tu carrera.", 403);
        }

        $subjectSemester = (int) ($subject->semester ?? 1);
        if ($subjectSemester > 8) {
            return $this->fail("La materia {$subject->subject_name} es de Pasantías, no se puede programar.");
        }

        if ((int) ($data['semester'] ?? 0) !== $subjectSemester) {
            return $this->fail(
                "La materia {$subject->subject_name} pertenece al Semestre {$subjectSemester}, no al " . (int) ($data['semester'] ?? 0) . '.'
            );
        }

        // Validar profesor si viene
        $teacherId = isset($subj['teacher_id']) && (int) $subj['teacher_id'] > 0
            ? (int) $subj['teacher_id']
            : null;
        if ($teacherId !== null) {
            $teacher = $this->userAccountDAO->findById($teacherId);
            if ($teacher === null) {
                return $this->fail("El profesor #{$teacherId} no existe.", 404);
            }
            if (strtolower((string) ($teacher->status ?? 'active')) === 'inactive') {
                return $this->fail("El profesor #{$teacherId} está inactivo.", 422);
            }
        }

        // Normalizar slots
        $slots = [];
        foreach ($subj['schedule_slots'] as $slot) {
            $s = ScheduleSlotHelper::normalizeTime((string) $slot['start_time']);
            $e = ScheduleSlotHelper::normalizeTime((string) $slot['end_time']);
            if ($s >= $e) {
                return $this->fail("Horario inválido para {$subject->subject_name}.");
            }
            $slots[] = [
                'day_of_week' => (string) $slot['day_of_week'],
                'start_time'  => $s,
                'end_time'    => $e,
                'classroom'   => trim((string) ($slot['classroom'] ?? $data['classroom'] ?? 'Aula 01')) ?: 'Aula 01',
            ];
        }

        if (empty($slots)) {
            return $this->fail("La materia {$subject->subject_name} no tiene horario.");
        }

        $overlaps = ScheduleSlotHelper::findInternalOverlap($slots);
        if (!empty($overlaps)) {
            return $this->fail("{$subject->subject_name}: " . $overlaps[0]);
        }

        $validatedSubjects[] = [
            'subject'     => $subject,
            'teacher_id'  => $teacherId,
            'slots'       => $slots,
        ];
    }

    // 2) Validar choques ENTRE las materias del mismo batch
    //    Dos materias de la misma sesión NO pueden solaparse en horario
    for ($i = 0; $i < count($validatedSubjects); $i++) {
        for ($j = $i + 1; $j < count($validatedSubjects); $j++) {
            $a = $validatedSubjects[$i];
            $b = $validatedSubjects[$j];
            foreach ($a['slots'] as $slotA) {
                foreach ($b['slots'] as $slotB) {
                    if ($slotA['day_of_week'] !== $slotB['day_of_week']) continue;
                    if (!ScheduleSlotHelper::rangesOverlap($slotA['start_time'], $slotA['end_time'], $slotB['start_time'], $slotB['end_time'])) continue;
                    return $this->fail(
                        "Las materias {$a['subject']->subject_name} y {$b['subject']->subject_name} se solapan el {$slotA['day_of_week']} en {$slotA['start_time']}-{$slotA['end_time']}."
                    );
                }
            }
        }
    }

    // 3) Validar choques CONTRA las secciones ya existentes en la BD
    //    (pero NO contra las que se están creando en este batch)
    foreach ($validatedSubjects as $entry) {
        $conflicts = $this->scheduleService->findConflicts(
            periodId: (int) $period->id,
            teacherId: $entry['teacher_id'],
            sectionName: $sectionName,
            classroom: (string) ($data['classroom'] ?? 'Aula 01'),
            proposedSlots: $entry['slots'],
            ignoreSectionId: null,
        );
        if (!empty($conflicts)) {
            return [
                'ok'        => false,
                'message'   => $conflicts[0],
                'conflicts' => $conflicts,
                'status'    => 422,
            ];
        }
    }

    // 4) Ahora sí: transacción que inserta todas las materias
    $sectionIds = [];
    DB::transaction(function () use ($validatedSubjects, $sectionName, $data, $period, $actorId, &$sectionIds) {
        foreach ($validatedSubjects as $entry) {
            $primarySlot = $entry['slots'][0];
            $sectionId = $this->sectionDAO->createReturningId([
                'subject_id'        => (int) $entry['subject']->id,
                'teacher_id'        => $entry['teacher_id'],
                'period_id'         => (int) $period->id,
                'section_name'      => $sectionName,
                'day_of_week'       => $primarySlot['day_of_week'],
                'start_time'        => $primarySlot['start_time'],
                'end_time'          => $primarySlot['end_time'],
                'tolerance_minutes' => (int) ($data['tolerance_minutes'] ?? 15),
                'classroom'         => (string) ($data['classroom'] ?? 'Aula 01'),
                'status'            => 'Active',
            ]);
            $this->scheduleDAO->replaceSlots($sectionId, $entry['slots']);
            if ($entry['teacher_id'] !== null) {
                $this->teacherSubjectDAO->assignTeacherToSubject(
                    $entry['teacher_id'],
                    (int) $entry['subject']->id,
                    $actorId
                );
            }
            $sectionIds[] = $sectionId;
        }
    });

    return [
        'ok'         => true,
        'reset_form' => true,
        'message'    => sprintf(
            'Sesión %s guardada con %d materia(s).',
            $sectionName,
            count($validatedSubjects)
        ),
        'section_ids'=> $sectionIds,
        'status'     => 201,
    ];
}
}