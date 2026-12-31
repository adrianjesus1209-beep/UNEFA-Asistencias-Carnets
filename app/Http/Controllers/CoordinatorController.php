<?php

namespace App\Http\Controllers;

use App\DAO\Contracts\AcademicPeriodDAOInterface;
use App\DAO\Contracts\AttendanceDAOInterface;
use App\DAO\Contracts\AuditLogDAOInterface;
use App\DAO\Contracts\CareerDAOInterface;
use App\DAO\Contracts\ProfileDAOInterface;
use App\DAO\Contracts\RoleDAOInterface;
use App\DAO\Contracts\SectionDAOInterface;
use App\DAO\Contracts\SectionEnrollmentDAOInterface;
use App\DAO\Contracts\SubjectDAOInterface;
use App\Http\Requests\Coordinator\AssignUserAsTeacherRequest;
use App\Http\Requests\Coordinator\ClosePeriodRequest;
use App\Http\Requests\Coordinator\CoordinatorDashboardRequest;
use App\Http\Requests\Coordinator\ScanProfessorQrRequest;
use App\Http\Requests\Coordinator\ScheduleAvailabilityRequest;
use App\Http\Requests\Coordinator\StorePeriodRequest;
use App\Http\Requests\Coordinator\StoreProfilePhotoRequest;
use App\Http\Requests\Coordinator\StoreSectionRequest;
use App\Http\Requests\Coordinator\StoreSubjectRequest;
use App\Http\Requests\Coordinator\StoreTeacherRequest;
use App\Http\Requests\Coordinator\TeacherAttendancesRequest;
use App\Http\Requests\Coordinator\ToggleTeacherStatusRequest;
use App\Http\Requests\Coordinator\UpdateSectionClassroomRequest;
use App\Http\Requests\Coordinator\UpdateSectionTeacherRequest;
use App\Http\Requests\Coordinator\StoreSessionBatchRequest;
use App\Services\Coordinator\CoordinatorContextService;
use App\Services\Coordinator\PeriodService;
use App\Services\Coordinator\ScheduleService;
use App\Services\Coordinator\SectionService;
use App\Services\Coordinator\SubjectService;
use App\Services\Coordinator\TeacherAttendanceService;
use App\Services\Coordinator\TeacherService;
use App\Support\AuthMessages;
use App\Support\Coordinator\CoordinatorMessages;
use App\Support\Sanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CoordinatorController extends Controller
{
    public const MAX_ACADEMIC_SEMESTER = 8;
    public const INTERNSHIP_SEMESTER = 9;

    public function __construct(
        private readonly CoordinatorContextService $context,
        private readonly ScheduleService $scheduleService,
        private readonly SectionService $sectionService,
        private readonly SubjectService $subjectService,
        private readonly TeacherService $teacherService,
        private readonly TeacherAttendanceService $teacherAttendanceService,
        private readonly PeriodService $periodService,
        private readonly AcademicPeriodDAOInterface $academicPeriodDAO,
        private readonly CareerDAOInterface $careerDAO,
        private readonly SectionDAOInterface $sectionDAO,
        private readonly SectionEnrollmentDAOInterface $sectionEnrollmentDAO,
        private readonly AttendanceDAOInterface $attendanceDAO,
        private readonly RoleDAOInterface $roleDAO,
        private readonly AuditLogDAOInterface $auditLogDAO,
        private readonly ProfileDAOInterface $profileDAO,
        private readonly SubjectDAOInterface $subjectDAO,
    ) {}

    public function index(CoordinatorDashboardRequest $request): View
    {
        $user = $request->user();
        $assignedCareers = $this->context->assignedCareersForUser($user);
        $requestedCareerId = $this->context->resolveRequestedCareerId($request);
        $assignedCareer = $this->context->ensureCoordinator($user, $requestedCareerId);
        $validated = $request->validated();

        if (isset($validated['career_id']) && (int) $validated['career_id'] !== (int) $assignedCareer->id) {
            abort(403, AuthMessages::unauthorizedCareer());
        }

        $careerId = (int) $assignedCareer->id;

        $activePeriod = isset($validated['period_id'])
            ? $this->academicPeriodDAO->findById((int) $validated['period_id'])
            : $this->academicPeriodDAO->active();

        $careerStats = $this->careerDAO->statisticsByCareer($careerId);
        $registeredTeachersCount = count($this->teacherService->listForCareer($careerId));
        $activeSectionsCount = $activePeriod
            ? $this->sectionDAO->activeSectionsCountByCareer($careerId, (int) $activePeriod->id)
            : (int) ($careerStats['sections'] ?? 0);

        $sections = $activePeriod
            ? $this->sectionDAO->sectionsByCareer($careerId, (int) $activePeriod->id)
            : collect();

        $pendingEnrollments = $this->sectionEnrollmentDAO->pendingEnrollmentsByCareer($careerId);

        $careerAttendanceRate = 0.0;
        if ($activePeriod) {
            foreach ($this->attendanceDAO->statisticsByFaculty((int) $activePeriod->id) as $row) {
                if ((int) ($row->id ?? 0) === $careerId) {
                    $careerAttendanceRate = (float) ($row->rate ?? 0.0);
                    break;
                }
            }
        }

        $profile = $user->profile ?? $this->profileDAO->findById((int) ($user->profile_id ?? 0));
        $rawFullName = trim(implode(' ', array_filter([
            $profile->first_name ?? null,
            $profile->middle_name ?? null,
            $profile->last_name ?? null,
            $profile->second_last_name ?? null,
        ])));

        $safeName = Sanitizer::clean(
            $rawFullName !== '' ? $rawFullName : ($user->username ?? 'Coordinador Académico')
        ) ?? 'Coordinador Académico';

        $idType = ($profile && strtoupper((string) ($profile->id_type ?? 'V')) === 'E') ? 'E' : 'V';
        $idNumber = $profile
            ? (Sanitizer::cedula((string) ($profile->id_number ?? '')) ?? '00000000')
            : '00000000';

        $activeRoles = $this->roleDAO->activeRolesForUser((int) $user->id);
        $coordinatorRole = $activeRoles->firstWhere('role_name', 'Academic Coordinator');
        $credentialCode = Sanitizer::clean(
            (string) ($coordinatorRole->credential_number ?? $assignedCareer->career_code ?? ('COORD-' . $user->id))
        );

        $bannerData = [
            'nombre'       => $safeName,
            'cedula'       => $idType . '-' . $idNumber,
            'departamento' => 'Coordinación de ' . (Sanitizer::clean((string) $assignedCareer->career_name) ?? 'Carrera'),
            'subtitulo'    => $activePeriod
                ? 'Período Académico · ' . (Sanitizer::clean((string) ($activePeriod->period_name ?? $activePeriod->id)))
                : 'Decanato Académico',
            'matricula'    => $credentialCode ?? ('COORD-' . $user->id),
        ];

        $metrics = [
            'students'        => (int) ($careerStats['students'] ?? 0),
            'teachers'        => $registeredTeachersCount,
            'sections'        => (int) $activeSectionsCount,
            'attendance_rate' => number_format($careerAttendanceRate, 1) . '%',
            'pending_count'   => $pendingEnrollments->count(),
        ];

        $this->auditLogDAO->log(
            (int) $user->id,
            'coordinator.dashboard.view',
            'Consulta panel coordinación carrera ID ' . $careerId,
            $request->ip()
        );

        return view('dashboard.coordinator', [
            'bannerData'         => $bannerData,
            'metrics'            => $metrics,
            'career'             => $assignedCareer,
            'careers'            => $assignedCareers,
            'activePeriod'       => $activePeriod,
            'sections'           => $sections,
            'pendingEnrollments' => $pendingEnrollments,
        ]);
    }

    /* ============================================================
     * APIs
     * ============================================================ */

    public function dashboardApi(CoordinatorDashboardRequest $request): JsonResponse
    {
        $assignedCareer = $this->context->ensureCoordinator($request->user(), $this->context->resolveRequestedCareerId($request));
        $careerId = (int) $assignedCareer->id;

        $activePeriod = $this->academicPeriodDAO->active();
        $careerStats = $this->careerDAO->statisticsByCareer($careerId);
        $registeredTeachersCount = count($this->teacherService->listForCareer($careerId));

        $activeSectionsCount = $activePeriod
            ? $this->sectionDAO->activeSectionsCountByCareer($careerId, (int) $activePeriod->id)
            : (int) ($careerStats['sections'] ?? 0);

        $careerAttendanceRate = 0.0;
        if ($activePeriod) {
            foreach ($this->attendanceDAO->statisticsByFaculty((int) $activePeriod->id) as $row) {
                if ((int) ($row->id ?? 0) === $careerId) {
                    $careerAttendanceRate = (float) ($row->rate ?? 0.0);
                    break;
                }
            }
        }

        return response()->json([
            'data' => [
                'career_id' => $careerId,
                'stats'     => [
                    'matricula_carrera'  => (int) ($careerStats['students'] ?? 0),
                    'docentes_adscritos' => $registeredTeachersCount,
                    'secciones_activas'  => (int) $activeSectionsCount,
                    'asistencia_global'  => number_format($careerAttendanceRate, 1),
                ],
            ],
        ]);
    }

    public function supervisionApi(Request $request): JsonResponse
    {
        $assignedCareer = $this->context->ensureCoordinator($request->user(), $this->context->resolveRequestedCareerId($request));
        $careerId = (int) $assignedCareer->id;

        $activePeriod = $this->academicPeriodDAO->active();
        if (!$activePeriod) {
            return response()->json(['data' => []]);
        }

        $metric = (string) $request->query('metric', 'estudiantes');
        $sections = $this->sectionDAO->sectionsByCareer($careerId, (int) $activePeriod->id);

        $groupedBySectionName = [];
        foreach ($sections as $sec) {
            $secName = strtoupper(trim((string) ($sec->section_name ?? ('Sección #' . (int) $sec->id))));
            if (!isset($groupedBySectionName[$secName])) {
                $groupedBySectionName[$secName] = [
                    'section_name' => (string) ($sec->section_name ?? ('Sección #' . (int) $sec->id)),
                    'section_ids'  => [],
                    'subjects'     => [],
                ];
            }
            $groupedBySectionName[$secName]['section_ids'][] = (int) $sec->id;
            $groupedBySectionName[$secName]['subjects'][] = (string) ($sec->subject_name ?? '');
        }

        $series = [];
        foreach ($groupedBySectionName as $group) {
            $label = $group['section_name'];
            $sectionIds = $group['section_ids'];

            if ($metric === 'asistencia') {
                $totalRate = 0.0;
                foreach ($sectionIds as $sid) {
                    $stats = $this->attendanceDAO->statisticsBySection($sid);
                    $totalRate += (float) ($stats['attendance_rate'] ?? 0.0);
                }
                $rate = count($sectionIds) > 0 ? ($totalRate / count($sectionIds)) : 0.0;

                $series[] = [
                    'section' => $label,
                    'value'   => round($rate, 1),
                    'max'     => 100,
                    'detail'  => number_format($rate, 1) . '% asistencia',
                ];
                continue;
            }

            if ($metric === 'actas') {
                $closedSessions = \Illuminate\Support\Facades\DB::table('class_session')
                    ->whereIn('section_id', $sectionIds)
                    ->where('period_id', (int) $activePeriod->id)
                    ->where('status', 'Closed')
                    ->count();

                $series[] = [
                    'section' => $label,
                    'value'   => $closedSessions,
                    'max'     => max($closedSessions, 10),
                    'detail'  => $closedSessions . ' sesiones cerradas',
                ];
                continue;
            }

            $enrolledCount = $this->sectionEnrollmentDAO->countEnrolledBySections($sectionIds, (int) $activePeriod->id);
            $subjectsCount = count(array_filter($group['subjects']));
            $subjectsLabel = $subjectsCount > 1 ? " ({$subjectsCount} materias)" : '';

            $series[] = [
                'section' => $label,
                'value'   => $enrolledCount,
                'max'     => max($enrolledCount, 40),
                'detail'  => $enrolledCount . ' estudiantes' . $subjectsLabel,
            ];
        }

        usort($series, static fn ($a, $b) => strcmp($a['section'], $b['section']));

        return response()->json(['data' => array_values($series)]);
    }

    public function scheduleAvailabilityApi(ScheduleAvailabilityRequest $request): JsonResponse
    {
        $assignedCareer = $this->context->ensureCoordinator($request->user(), $this->context->resolveRequestedCareerId($request));
        $careerId = (int) $assignedCareer->id;

        $activePeriod = $this->academicPeriodDAO->active();
        $periodId = $activePeriod ? (int) $activePeriod->id : 1;

        $result = $this->scheduleService->buildAvailability($careerId, $request->validated(), $periodId);

        return response()->json($result);
    }

    public function coursesApi(Request $request): JsonResponse
    {
        $user = $request->user();
        $assignedCareers = $this->context->assignedCareersForUser($user);
        $assignedCareer = $this->context->ensureCoordinator($user, $this->context->resolveRequestedCareerId($request));
        $careerId = (int) $assignedCareer->id;
        $activePeriod = $this->academicPeriodDAO->active();

        $teachers = $this->teacherService->listForCareer($careerId);
        $otherCareerTeachers = $this->teacherService->listOtherCareerTeachers($careerId);

        $teacherIndex = [];
        foreach ($teachers as $idx => $t) {
            $teacherIndex[(int) $t['id']] = $idx;
        }

        $subjectsMap = [];
        foreach ($this->subjectDAO->orderedByCareer($careerId) as $row) {
            $sid = (int) $row->id;
            $semester = (int) ($row->semester ?? 1);
            if ($semester < 1 || $semester > self::MAX_ACADEMIC_SEMESTER) {
                $semester = 1;
            }
            $subjectsMap[$sid] = [
                'id'           => (string) $sid,
                'name'         => (string) ($row->subject_name ?? ('Materia #' . $sid)),
                'code'         => (string) ($row->subject_code ?? ''),
                'semester'     => $semester,
                'credit_units' => (int) ($row->credit_units ?? 3),
                'sections'     => [],
            ];
        }

        $sectionsRaw = $activePeriod
            ? $this->sectionDAO->sectionsByCareer($careerId, (int) $activePeriod->id)
            : collect();

        if ($sectionsRaw->isEmpty()) {
            $latestPeriodId = \Illuminate\Support\Facades\DB::table('section as sec')
                ->join('subject as sub', 'sec.subject_id', '=', 'sub.id')
                ->where('sub.career_id', $careerId)
                ->where('sec.status', 'Active')
                ->orderByDesc('sec.period_id')
                ->value('sec.period_id');

            if ($latestPeriodId) {
                $sectionsRaw = $this->sectionDAO->sectionsByCareer($careerId, (int) $latestPeriodId);
            }
        }

        $sectionsRaw = $sectionsRaw->sortBy([
            fn ($a, $b) => strcmp((string) ($a->section_name ?? ''), (string) ($b->section_name ?? '')),
            fn ($a, $b) => ((int) ($a->subject_id ?? 0)) <=> ((int) ($b->subject_id ?? 0)),
        ])->values();

        $sectionsList = [];
        $teacherNameResolver = fn (?int $tid) => $this->resolveTeacherName($tid, $teachers);

        foreach ($sectionsRaw as $sec) {
            $secId = (int) ($sec->id ?? 0);
            $secName = (string) ($sec->section_name ?? ('Sección #' . $secId));
            $subId = (int) ($sec->subject_id ?? 0);
            $subName = (string) ($sec->subject_name ?? '');
            $subCode = (string) ($sec->subject_code ?? '');
            $semester = (int) ($sec->semester ?? 1);

            if ($subId > 0 && isset($subjectsMap[$subId])) {
                if ($subName === '') $subName = $subjectsMap[$subId]['name'];
                if ($subCode === '') $subCode = $subjectsMap[$subId]['code'];
                $semester = $subjectsMap[$subId]['semester'];
            } else {
                $semester = ($semester >= 1 && $semester <= self::MAX_ACADEMIC_SEMESTER) ? $semester : 1;
            }

            $closedSessions = ($activePeriod)
                ? $this->sectionDAO->countClosedSessions($secId, (int) $activePeriod->id)
                : 0;

            $teacherId = isset($sec->teacher_id) && $sec->teacher_id !== null ? (int) $sec->teacher_id : null;
            $teacherName = trim((string) ($sec->teacher_name ?? ''));
            if ($teacherName === '') {
                $teacherName = $teacherNameResolver($teacherId);
            }

            $scheduleSlots = $this->scheduleService->slotsForSection($secId, $sec);

            $sectionItem = [
                'id'              => (string) $secId,
                'name'            => $secName,
                'subject_id'      => $subId > 0 ? (string) $subId : '',
                'subject_name'    => $subName !== '' ? $subName : 'Sin materia asignada',
                'semester'        => $semester,
                'teacher_id'      => $teacherId,
                'teacher_name'    => $teacherName,
                'day_of_week'     => $scheduleSlots[0]['day_of_week'] ?? (string) ($sec->day_of_week ?? 'Monday'),
                'start_time'      => $scheduleSlots[0]['start_time'] ?? (string) ($sec->start_time ?? '07:00:00'),
                'end_time'        => $scheduleSlots[0]['end_time'] ?? (string) ($sec->end_time ?? '07:45:00'),
                'classroom'       => (string) ($sec->classroom ?? 'Aula 01'),
                'schedule_slots'  => $scheduleSlots,
                'schedules'       => $scheduleSlots,
                'closed_sessions' => $closedSessions,
            ];
            $sectionsList[] = $sectionItem;

            if ($teacherId !== null && isset($teacherIndex[$teacherId])) {
                $teachers[$teacherIndex[$teacherId]]['assigned_sections'][] = [
                    'id'             => (string) $secId,
                    'name'           => $secName,
                    'subject_id'     => $subId > 0 ? (string) $subId : '',
                    'subject_name'   => $subName !== '' ? $subName : 'Sin materia asignada',
                    'semester'       => $semester,
                    'classroom'      => (string) ($sec->classroom ?? 'Aula 01'),
                    'schedule_slots' => $scheduleSlots,
                ];
            }

            if ($subId > 0 && isset($subjectsMap[$subId])) {
                $subjectsMap[$subId]['sections'][] = $sectionItem;
            }
        }

        $subjectsList = array_values($subjectsMap);
        usort($subjectsList, static fn ($a, $b) => ($a['semester'] <=> $b['semester']) ?: strcmp($a['name'], $b['name']));

        $semestersGrouped = [];
        for ($sem = 1; $sem <= self::MAX_ACADEMIC_SEMESTER; $sem++) {
            $semestersGrouped[$sem] = [
                'semester'       => $sem,
                'label'          => 'Semestre ' . $sem,
                'is_internship'  => false,
                'subjects_count' => 0,
                'sections_count' => 0,
                'subjects'       => [],
            ];
        }

        foreach ($subjectsList as $subj) {
            $sem = (int) $subj['semester'];
            if (!isset($semestersGrouped[$sem])) continue;
            $semestersGrouped[$sem]['subjects_count']++;
            $semestersGrouped[$sem]['sections_count'] += count($subj['sections']);
            $semestersGrouped[$sem]['subjects'][] = $subj;
        }

        $semestersOut = array_values($semestersGrouped);
        $semestersOut[] = [
            'semester'       => self::INTERNSHIP_SEMESTER,
            'label'          => 'Semestre 9 · Pasantías',
            'is_internship'  => true,
            'subjects_count' => 0,
            'sections_count' => 0,
            'subjects'       => [],
        ];

        $careersPayload = $assignedCareers->map(fn ($c) => [
            'id'   => (int) $c->id,
            'name' => (string) ($c->career_name ?? 'Carrera'),
            'code' => (string) ($c->career_code ?? ''),
        ])->values()->all();

        return response()->json([
            'career'                => [
                'id'   => $careerId,
                'name' => (string) ($assignedCareer->career_name ?? 'Carrera'),
                'code' => (string) ($assignedCareer->career_code ?? ''),
            ],
            'careers'               => $careersPayload,
            'period'                => $activePeriod ? [
                'id'   => (int) $activePeriod->id,
                'name' => (string) ($activePeriod->period_name ?? ('Período #' . $activePeriod->id)),
            ] : null,
            'max_semester'          => self::MAX_ACADEMIC_SEMESTER,
            'data'                  => $subjectsList,
            'subjects'              => $subjectsList,
            'sections'              => $sectionsList,
            'teachers'              => $teachers,
            'other_career_teachers' => $otherCareerTeachers,
            'semesters'             => $semestersOut,
        ]);
    }

    public function teacherCandidatesApi(Request $request): JsonResponse
    {
        $assignedCareer = $this->context->ensureCoordinator($request->user(), $this->context->resolveRequestedCareerId($request));
        return response()->json($this->teacherService->candidates((int) $assignedCareer->id));
    }

    public function assignUserAsTeacherApi(AssignUserAsTeacherRequest $request): JsonResponse
{
    $userId = (int) $request->validated()['user_id'];

    $assignedCareer = $this->context->ensureCoordinator($request->user(), $this->context->resolveRequestedCareerId($request));
    $result = $this->teacherService->assignUserAsTeacher($userId, (int) $assignedCareer->id);
    $status = $result['status'] ?? 200;

    if ($result['ok'] ?? false) {
        $this->auditLogDAO->log(
            (int) $request->user()->id,
            'coordinator.user.assigned_teacher',
            "Asignó rol Profesor a usuario ID {$userId} en carrera ID {$assignedCareer->id} (conservando sus demás roles)",
            $request->ip()
        );
    }

    unset($result['status']);
    return response()->json($result, $status);
}

    public function storeSubjectApi(StoreSubjectRequest $request): JsonResponse
    {
        $assignedCareer = $this->context->ensureCoordinator($request->user(), $this->context->resolveRequestedCareerId($request));
        $result = $this->subjectService->create(
            (int) $assignedCareer->id,
            $request->validated(),
            $assignedCareer,
            (int) $request->user()->id
        );
        $status = $result['status'] ?? 201;

        if ($result['ok'] ?? false) {
            $this->auditLogDAO->log(
                (int) $request->user()->id,
                'coordinator.subject.created',
                'Registró materia "' . $result['data']['name'] . '" (' . $result['data']['code'] . ') en Semestre ' . $result['data']['semester'] . ' (carrera ' . $assignedCareer->id . ')',
                $request->ip()
            );
        }

        unset($result['status']);
        return response()->json($result, $status);
    }

    public function storeSectionApi(StoreSectionRequest $request): JsonResponse
    {
        $user = $request->user();
        $assignedCareer = $this->context->ensureCoordinator($user, $this->context->resolveRequestedCareerId($request));
        $careerIds = $this->context->careerIds($user);

        $result = $this->sectionService->storeOrUpdate(
            (int) $assignedCareer->id,
            $request->validated(),
            (int) $user->id,
            $careerIds
        );
        $status = $result['status'] ?? 201;

        if ($result['ok'] ?? false) {
            $this->auditLogDAO->log(
                (int) $user->id,
                'coordinator.section.created',
                'Guardó sesión "' . $result['data']['name'] . '" para materia ID ' . $result['data']['subject_id'],
                $request->ip()
            );
        }

        unset($result['status']);
        return response()->json($result, $status);
    }

    public function updateSectionClassroomApi(UpdateSectionClassroomRequest $request, int $sectionId): JsonResponse
    {
        $user = $request->user();
        $assignedCareer = $this->context->ensureCoordinator($user, $this->context->resolveRequestedCareerId($request));
        $careerIds = $this->context->careerIds($user);

        $result = $this->sectionService->updateClassroom(
            $sectionId,
            (string) $request->validated()['classroom'],
            (int) $assignedCareer->id,
            $careerIds
        );
        $status = $result['status'] ?? 200;

        if ($result['ok'] ?? false) {
            $this->auditLogDAO->log(
                (int) $user->id,
                'coordinator.section.classroom_updated',
                'Actualizó aula a "' . $result['data']['classroom'] . '" en sección ID ' . $sectionId,
                $request->ip()
            );
        }

        unset($result['status']);
        return response()->json($result, $status);
    }

    public function destroySectionApi(Request $request, int $sectionId): JsonResponse
    {
        $user = $request->user();
        $this->context->ensureCoordinator($user, $this->context->resolveRequestedCareerId($request));
        $careerIds = $this->context->careerIds($user);

        $result = $this->sectionService->destroy($sectionId, $careerIds);
        $status = $result['status'] ?? 200;

        if ($result['ok'] ?? false) {
            $this->auditLogDAO->log(
                (int) $user->id,
                'coordinator.section.deleted',
                'Eliminó sesión ID ' . $sectionId,
                $request->ip()
            );
        }

        unset($result['status']);
        return response()->json($result, $status);
    }

    public function clearSectionScheduleApi(Request $request, int $sectionId): JsonResponse
    {
        $user = $request->user();
        $this->context->ensureCoordinator($user, $this->context->resolveRequestedCareerId($request));
        $careerIds = $this->context->careerIds($user);

        $result = $this->sectionService->clearSchedule($sectionId, $careerIds);
        $status = $result['status'] ?? 200;

        if ($result['ok'] ?? false) {
            $this->auditLogDAO->log(
                (int) $user->id,
                'coordinator.section.schedule_cleared',
                'Limpió el horario de la sección ID ' . $sectionId,
                $request->ip()
            );
        }

        unset($result['status']);
        return response()->json($result, $status);
    }

    public function updateSectionTeacherApi(UpdateSectionTeacherRequest $request, int $sectionId): JsonResponse
    {
        $user = $request->user();
        $assignedCareer = $this->context->ensureCoordinator($user, $this->context->resolveRequestedCareerId($request));
        $careerIds = $this->context->careerIds($user);
        $validated = $request->validated();

        $newTeacherId = isset($validated['teacher_id']) && (int) $validated['teacher_id'] > 0
            ? (int) $validated['teacher_id']
            : null;

        $result = $this->sectionService->updateTeacher(
            $sectionId,
            $newTeacherId,
            (int) $user->id,
            (int) $assignedCareer->id,
            $careerIds
        );
        $status = $result['status'] ?? 200;

        if ($result['ok'] ?? false) {
            $this->auditLogDAO->log(
                (int) $user->id,
                $newTeacherId === null ? 'coordinator.section.teacher_removed' : 'coordinator.section.teacher_changed',
                $newTeacherId === null
                    ? 'Quitó el profesor asignado en sección ID ' . $sectionId
                    : 'Cambió profesor a ID ' . $newTeacherId . ' en sección ID ' . $sectionId,
                $request->ip()
            );
        }

        unset($result['status']);
        return response()->json($result, $status);
    }

    public function toggleTeacherStatusApi(ToggleTeacherStatusRequest $request, int $teacherId): JsonResponse
    {
        $user = $request->user();
        $assignedCareer = $this->context->ensureCoordinator($user, $this->context->resolveRequestedCareerId($request));
        $isActive = (bool) $request->validated()['is_active'];

        $result = $this->teacherService->toggleStatus($teacherId, $isActive, (int) $assignedCareer->id, (int) $user->id);
        $status = $result['status'] ?? 200;

        if ($result['ok'] ?? false) {
            $this->auditLogDAO->log(
                (int) $user->id,
                'coordinator.teacher.status_updated',
                ($isActive ? 'Activó' : 'Desactivó') . ' al profesor ID ' . $teacherId,
                $request->ip()
            );
        }

        unset($result['status']);
        return response()->json($result, $status);
    }

    public function storeTeacherApi(StoreTeacherRequest $request): JsonResponse
    {
        $user = $request->user();
        $assignedCareer = $this->context->ensureCoordinator($user, $this->context->resolveRequestedCareerId($request));

        $result = $this->teacherService->create(
            (int) $assignedCareer->id,
            $request->validated(),
            (int) $user->id
        );
        $status = $result['status'] ?? 201;

        if ($result['ok'] ?? false) {
            $this->auditLogDAO->log(
                (int) $user->id,
                'coordinator.teacher.created',
                'Registró profesor ' . $result['data']['full_name'] . ' (' . $result['data']['email'] . ') en carrera ' . $assignedCareer->id,
                $request->ip()
            );
        }

        unset($result['status']);
        return response()->json($result, $status);
    }

    public function storeProfilePhoto(StoreProfilePhotoRequest $request): JsonResponse
    {
        $user = $request->user();
        $this->context->ensureCoordinator($user, $this->context->resolveRequestedCareerId($request));

        $profile = $user->profile ?? $this->profileDAO->findById((int) ($user->profile_id ?? 0));
        abort_if($profile === null, 404, CoordinatorMessages::PROFILE_NOT_FOUND);

        $file = $request->file('profile_photo');
        $path = $file->store('profiles/coordinators', 'public');

        if (!empty($profile->profile_picture) && Storage::disk('public')->exists($profile->profile_picture)) {
            Storage::disk('public')->delete($profile->profile_picture);
        }

        $this->profileDAO->update((int) $profile->id, ['profile_picture' => $path]);

        if (\Illuminate\Support\Facades\Schema::hasTable('profile') && \Illuminate\Support\Facades\Schema::hasColumn('profile', 'photo_path')) {
            \Illuminate\Support\Facades\DB::table('profile')->where('id', (int) $profile->id)->update(['photo_path' => $path]);
        }

        $this->auditLogDAO->log(
            (int) $user->id,
            'coordinator.profile.photo_updated',
            'Actualizó su foto de perfil (' . $path . ')',
            $request->ip()
        );

        return response()->json([
            'ok'         => true,
            'message'    => CoordinatorMessages::PHOTO_UPDATED,
            'photo_path' => $path,
            'photo_url'  => Storage::disk('public')->url($path),
        ]);
    }

    public function scanProfessorQr(ScanProfessorQrRequest $request): JsonResponse
{
    $user = $request->user();
    $assignedCareer = $this->context->ensureCoordinator($user, $this->context->resolveRequestedCareerId($request));
    $careerIds = $this->context->careerIds($user);

    $result = $this->teacherAttendanceService->scanQr(
        (int) $user->id,
        (int) $assignedCareer->id,
        $careerIds,
        $request->validated()
    );

    //  FORZAR entero: si viene string, castearlo; si no, default 200
    $status = isset($result['status']) && is_numeric($result['status'])
        ? (int) $result['status']
        : 200;

    if ($result['ok'] ?? false) {
        $method = $request->validated()['registration_method'] ?? 'QR';
        $this->auditLogDAO->log(
            (int) $user->id,
            $method === 'Manual' ? 'coordinator.teacher.manual_attendance' : 'coordinator.teacher.qr_present',
            "Marcó {$result['status']} ({$method}) al profesor ID " . $result['teacher']['id'],
            $request->ip()
        );
    }

    unset($result['status']);
    return response()->json($result, $status);
}

    public function teacherAttendancesApi(TeacherAttendancesRequest $request): JsonResponse
    {
        $assignedCareer = $this->context->ensureCoordinator($request->user(), $this->context->resolveRequestedCareerId($request));
        return response()->json(
            $this->teacherAttendanceService->list((int) $assignedCareer->id, $request->validated())
        );
    }

    public function periodsApi(Request $request): JsonResponse
    {
        $user = $request->user();
        $assignedCareers = $this->context->assignedCareersForUser($user);
        $this->context->ensureCoordinator($user, $this->context->resolveRequestedCareerId($request));

        return response()->json($this->periodService->list($assignedCareers->all()));
    }

    public function storePeriodApi(StorePeriodRequest $request): JsonResponse
    {
        $this->context->ensureCoordinator($request->user(), $this->context->resolveRequestedCareerId($request));

        $result = $this->periodService->store($request->validated());
        $status = $result['status'] ?? 201;

        if ($result['ok'] ?? false) {
            $this->auditLogDAO->log(
                (int) $request->user()->id,
                'coordinator.period.created',
                'Registró y activó período académico "' . $result['data']['name'] . '" (ID ' . $result['data']['id'] . ')',
                $request->ip()
            );
        }

        unset($result['status']);
        return response()->json($result, $status);
    }

    public function closePeriodApi(ClosePeriodRequest $request, ?int $periodId = null): JsonResponse
    {
        $user = $request->user();
        $assignedCareer = $this->context->ensureCoordinator($user, $this->context->resolveRequestedCareerId($request));

        $result = $this->periodService->close((int) $assignedCareer->id, $periodId);
        $status = $result['status'] ?? 200;

        if ($result['ok'] ?? false) {
            $this->auditLogDAO->log(
                (int) $user->id,
                'coordinator.period.closed',
                sprintf(
                    'Terminó período (ID %d): %d secciones inactivas, %d sesiones cerradas, %d inscripciones inactivas',
                    $periodId ?? 0,
                    $result['cascade_summary']['sections_inactivated'],
                    $result['cascade_summary']['sessions_closed'],
                    $result['cascade_summary']['enrollments_inactivated']
                ),
                $request->ip()
            );
        }

        unset($result['status']);
        return response()->json($result, $status);
    }

    /* ============================================================
     * HELPERS PRIVADOS
     * ============================================================ */

    private function resolveTeacherName(?int $teacherId, array $teachers): string
    {
        if (!$teacherId) {
            return 'Sin profesor asignado';
        }
        foreach ($teachers as $t) {
            if ((int) $t['id'] === $teacherId) {
                return (string) $t['full_name'];
            }
        }
        return 'Docente #' . $teacherId;
    }

    public function storeSessionBatchApi(StoreSessionBatchRequest $request): JsonResponse
{
    $user = $request->user();
    $assignedCareer = $this->context->ensureCoordinator($user, $this->context->resolveRequestedCareerId($request));
    $careerIds = $this->context->careerIds($user);

    $result = $this->sectionService->storeBatch(
        (int) $assignedCareer->id,
        $request->validated(),
        (int) $user->id,
        $careerIds
    );
    $status = $result['status'] ?? 201;

    if ($result['ok'] ?? false) {
        $this->auditLogDAO->log(
            (int) $user->id,
            'coordinator.section.batch_created',
            'Guardó sesión "' . $request->input('section_name') . '" con ' . count($request->input('subjects', [])) . ' materia(s)',
            $request->ip()
        );
    }

    unset($result['status']);
    return response()->json($result, $status);
}

}