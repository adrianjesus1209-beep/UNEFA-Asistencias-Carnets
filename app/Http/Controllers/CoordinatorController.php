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
use App\Http\Requests\Coordinator\CoordinatorDashboardRequest;
use App\Support\AuthMessages;
use App\Support\Sanitizer;
use Illuminate\View\View;

class CoordinatorController extends Controller
{
    public function __construct(
        private readonly AcademicPeriodDAOInterface $academicPeriodDAO,
        private readonly CareerDAOInterface $careerDAO,
        private readonly SectionDAOInterface $sectionDAO,
        private readonly SectionEnrollmentDAOInterface $sectionEnrollmentDAO,
        private readonly AttendanceDAOInterface $attendanceDAO,
        private readonly RoleDAOInterface $roleDAO,
        private readonly AuditLogDAOInterface $auditLogDAO,
        private readonly ProfileDAOInterface $profileDAO,
    ) {}

    public function index(CoordinatorDashboardRequest $request): View
    {
        $user = $request->user();
        abort_if($user === null, 403, AuthMessages::unauthenticated());

        $validated = $request->validated();

        // 1) Exigir que el rol principal activo sea Academic Coordinator
        $primaryRole = $this->roleDAO->primaryRoleName((int) $user->id);
        abort_if(
            $primaryRole !== 'Academic Coordinator',
            403,
            AuthMessages::unauthorizedDashboard()
        );

        // 2) Resolver exclusivamente la carrera donde este usuario es coordinador
        $allCareers = $this->careerDAO->all();
        $assignedCareer = $allCareers->first(function ($career) use ($user) {
            return $this->careerDAO->coordinatorOf((int) $career->id) === (int) $user->id;
        });

        abort_if($assignedCareer === null, 403, AuthMessages::noAssignedCareer());

        if (isset($validated['career_id']) && (int) $validated['career_id'] !== (int) $assignedCareer->id) {
            abort(403, AuthMessages::unauthorizedCareer());
        }

        $careerId = (int) $assignedCareer->id;

        // 3) Período académico activo o solicitado
        $activePeriod = isset($validated['period_id'])
            ? $this->academicPeriodDAO->findById((int) $validated['period_id'])
            : $this->academicPeriodDAO->active();

        // 4) Métricas y listados exclusivos de su carrera
        $careerStats = $this->careerDAO->statisticsByCareer($careerId);
        $activeSectionsCount = $activePeriod
            ? $this->sectionDAO->activeSectionsCountByCareer($careerId, (int) $activePeriod->id)
            : (int) ($careerStats['sections'] ?? 0);

        $sections = $activePeriod
            ? $this->sectionDAO->sectionsByCareer($careerId, (int) $activePeriod->id)
            : collect();

        $pendingEnrollments = $this->sectionEnrollmentDAO->pendingEnrollmentsByCareer($careerId);

        // 5) Porcentaje de asistencia de su carrera en el período
        $careerAttendanceRate = 0.0;
        if ($activePeriod) {
            $facultyStats = $this->attendanceDAO->statisticsByFaculty((int) $activePeriod->id);
            foreach ($facultyStats as $row) {
                if ((int) ($row->id ?? 0) === $careerId) {
                    $careerAttendanceRate = (float) ($row->rate ?? 0.0);
                    break;
                }
            }
        }

        // 6) Datos del banner del propio usuario autenticado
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
            'teachers'        => (int) ($careerStats['teachers'] ?? 0),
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
            'activePeriod'       => $activePeriod,
            'sections'           => $sections,
            'pendingEnrollments' => $pendingEnrollments,
        ]);
    }
}