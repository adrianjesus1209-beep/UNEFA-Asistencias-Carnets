<?php

namespace App\Services\Director;

use App\DAO\Contracts\AcademicPeriodDAOInterface;
use App\DAO\Contracts\AttendanceDAOInterface;
use App\DAO\Contracts\AuditLogDAOInterface;
use App\DAO\Contracts\CareerDAOInterface;
use App\DAO\Contracts\RoleDAOInterface;
use App\DAO\Contracts\SectionEnrollmentDAOInterface;
use App\DAO\Contracts\UserAccountDAOInterface;
use App\Models\Career;
use App\Models\Profile;
use App\Models\Section;
use App\Models\SectionEnrollment;
use App\Models\Subject;
use App\Models\UserAccount;
use App\Support\Sanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DirectorDashboardService
{
    public function __construct(
        private readonly AcademicPeriodDAOInterface $periodDAO,
        private readonly CareerDAOInterface $careerDAO,
        private readonly RoleDAOInterface $roleDAO,
        private readonly SectionEnrollmentDAOInterface $enrollmentDAO,
        private readonly AttendanceDAOInterface $attendanceDAO,
        private readonly AuditLogDAOInterface $auditLogDAO,
        private readonly UserAccountDAOInterface $userDAO,
    ) {}

    public function resolveAuthenticatedUserId(Request $request): ?int
    {
        $sanctumUser = $request->user('sanctum') ?? $request->user();
        if ($sanctumUser && isset($sanctumUser->id) && (int) $sanctumUser->id > 0) {
            return (int) $sanctumUser->id;
        }

        $authId = Auth::id();
        if (is_numeric($authId) && (int) $authId > 0) {
            return (int) $authId;
        }

        foreach (['user_id', 'auth_user_id'] as $key) {
            $sessionId = $request->session()->get($key);
            if (is_numeric($sessionId) && (int) $sessionId > 0) {
                return (int) $sessionId;
            }
        }

        return null;
    }

    public function hasAuthorizedDirectorRole(int $userId): bool
    {
        $user = $this->userDAO->findById($userId);
        if (! $user || ! $user->isActive()) {
            return false;
        }

        foreach ($this->roleDAO->activeRolesForUser($userId) as $role) {
            if (in_array((string) ($role->role_name ?? ''), ['Director', 'Super Administrator'], true)) {
                return true;
            }
        }

        return false;
    }

    public function getDashboardData(int $userId, array $filters = []): array
    {
        $account = $this->userDAO->findWithProfile($userId);
        $profile = $account?->profile;

        $activePeriod = isset($filters['period_id']) && (int) $filters['period_id'] > 0
            ? $this->periodDAO->findById((int) $filters['period_id'])
            : $this->periodDAO->active();

        $activePeriod ??= $this->periodDAO->active();
        $periodId = (int) ($activePeriod?->id ?? 1);
        $periodName = Sanitizer::clean((string) ($activePeriod?->period_name ?? '')) ?? '';

        $periodStats = $this->periodDAO->statistics($periodId);
        $attendanceRate = (float) ($periodStats['attendance_rate'] ?? 0.0);

        $coordinatorsCatalog = $this->getCoordinatorsCatalog();
        $coordinatorsMap = [];
        foreach ($coordinatorsCatalog as $coordItem) {
            $coordinatorsMap[(int) $coordItem['id']] = (string) $coordItem['nombre'];
        }

        $careers = $this->careerDAO->allWithStatistics();
        $careerItems = [];
        $totalStudents = 0;

        foreach ($careers as $career) {
            $careerId = (int) $career->id;
            $students = (int) ($career->student_count ?? 0);
            $sections = (int) ($career->active_section_count ?? 0);

            $stats = $this->careerDAO->statisticsByCareer($careerId);
            $teachers = (int) ($stats['teachers'] ?? 0);

            $semestres = $this->getCareerSemestersBreakdown($careerId, $periodId);

            $totalStudents += $students;

            $coordId = $career->coordinator_id ? (int) $career->coordinator_id : null;
            $coordName = ($coordId !== null && isset($coordinatorsMap[$coordId]))
                ? $coordinatorsMap[$coordId]
                : 'Sin coordinador asignado';

            $careerItems[] = [
                'id'              => $careerId,
                'codigo'          => Sanitizer::clean((string) $career->career_code) ?? '',
                'nombre'          => Sanitizer::clean((string) $career->career_name) ?? '',
                'coordinador_id'  => $coordId,
                'coordinador'     => Sanitizer::clean($coordName) ?? 'Sin coordinador asignado',
                'alumnos'         => $students,
                'docentes'        => $teachers,
                'secciones'       => $sections,
                'porcentaje_base' => min(100, max(0, (int) round($attendanceRate))),
                'semestres'       => $semestres,
            ];
        }

        $totalStaff = $this->userDAO->countActiveStaff();
        $activeTeachersCount = UserAccount::query()
            ->join('user_role', 'user_role.user_id', '=', 'user_account.id')
            ->join('system_role', 'system_role.id', '=', 'user_role.role_id')
            ->where('user_account.status', 'Approved')
            ->where('user_role.is_active', 1)
            ->where('system_role.role_name', 'Teacher')
            ->distinct('user_account.id')
            ->count('user_account.id');

        $qrTodayCount = $this->attendanceDAO->countQrAccessesByPeriod($periodId);

        return [
            'director' => $this->buildDirectorProfileData($account, $profile, $userId),
            'periodo'  => [
                'id'     => $periodId,
                'nombre' => $periodName,
            ],
            'metricas' => [
                'matricula_total'         => $totalStudents,
                'estudiantes_registrados' => $totalStudents,
                'profesores_activos'      => $activeTeachersCount,
                'personal_activo'         => $totalStaff,
                'asistencia_general'      => number_format($attendanceRate, 1, '.', '') . '%',
                'lecturas_qr'             => $qrTodayCount,
            ],
            'carreras'      => $careerItems,
            'coordinadores' => $coordinatorsCatalog,
        ];
    }

    private function getCareerSemestersBreakdown(int $careerId, int $periodId): array
    {
        $subjects = Subject::query()
            ->where('career_id', $careerId)
            ->orderBy('semester')
            ->get();

        if ($subjects->isEmpty()) {
            return [];
        }

        $subjectIds = $subjects->pluck('id')->all();

        $sections = Section::query()
            ->whereIn('subject_id', $subjectIds)
            ->when($periodId > 0, fn ($q) => $q->where('period_id', $periodId))
            ->get();

        if ($sections->isEmpty()) {
            $sections = Section::query()
                ->whereIn('subject_id', $subjectIds)
                ->get();
        }

        if ($sections->isEmpty()) {
            return [];
        }

        $sectionIds = $sections->pluck('id')->all();

        $enrollmentsBySection = SectionEnrollment::query()
            ->whereIn('section_id', $sectionIds)
            ->where(function ($q) {
                $q->whereNull('status')->orWhereNotIn('status', ['Withdrawn', 'Rejected']);
            })
            ->get()
            ->groupBy('section_id');

        $grouped = [];

        foreach ($subjects as $subject) {
            $sem = $subject->semester !== null ? (int) $subject->semester : 0;
            if (! isset($grouped[$sem])) {
                $grouped[$sem] = [
                    'semester'    => $sem > 0 ? $sem : 'Sin semestre',
                    'student_ids' => [],
                    'teacher_ids' => [],
                    'sections'    => 0,
                ];
            }

            $subjectSections = $sections->where('subject_id', $subject->id);
            $grouped[$sem]['sections'] += $subjectSections->count();

            foreach ($subjectSections as $section) {
                if (! empty($section->teacher_id)) {
                    $grouped[$sem]['teacher_ids'][(int) $section->teacher_id] = true;
                }

                foreach ($enrollmentsBySection->get($section->id, collect()) as $enrollment) {
                    if (! empty($enrollment->student_id)) {
                        $grouped[$sem]['student_ids'][(int) $enrollment->student_id] = true;
                    }
                }
            }
        }

        ksort($grouped);

        $breakdown = [];
        foreach ($grouped as $item) {
            $studentsCount = count($item['student_ids']);
            $teachersCount = count($item['teacher_ids']);
            $sectionsCount = (int) $item['sections'];

            if ($studentsCount > 0 || $teachersCount > 0 || $sectionsCount > 0) {
                $breakdown[] = [
                    'semester' => $item['semester'],
                    'students' => $studentsCount,
                    'teachers' => $teachersCount,
                    'sections' => $sectionsCount,
                ];
            }
        }

        return $breakdown;
    }

    public function registerCoordinator(int $directorUserId, array $data, string $ipAddress): array
    {
        $idType = strtoupper(trim((string) ($data['id_type'] ?? 'V')));
        $idNumber = preg_replace('/\D+/', '', (string) ($data['id_number'] ?? ''));
        $firstName = trim((string) ($data['first_name'] ?? ''));
        $middleName = isset($data['middle_name']) ? trim((string) $data['middle_name']) : null;
        $lastName = trim((string) ($data['last_name'] ?? ''));
        $secondLastName = isset($data['second_last_name']) ? trim((string) $data['second_last_name']) : null;
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $careerId = ! empty($data['career_id']) ? (int) $data['career_id'] : null;

        if ($idNumber === '' || $firstName === '' || $lastName === '' || $email === '' || $password === '') {
            return ['ok' => false, 'message' => 'Todos los campos obligatorios deben estar completos.'];
        }

        if ($this->userDAO->findByEmail($email) !== null) {
            return ['ok' => false, 'message' => 'Ya existe un usuario registrado con ese correo electrónico.'];
        }

        if ($this->userDAO->findByIdNumber($idType, $idNumber) !== null) {
            return ['ok' => false, 'message' => 'Ya existe un perfil registrado con ese número de cédula.'];
        }

        $career = null;
        if ($careerId !== null) {
            $career = $this->careerDAO->findById($careerId);
            if ($career === null) {
                return ['ok' => false, 'message' => 'La carrera seleccionada para asignar no existe.'];
            }
        }

        $roleId = $this->roleDAO->findRoleIdByName('Academic Coordinator')
            ?? $this->roleDAO->findRoleIdByName('Coordinator');

        if ($roleId === null) {
            return ['ok' => false, 'message' => 'No se encontró el rol de Coordinador Académico en el sistema.'];
        }

        try {
            $coordinatorId = DB::transaction(function () use (
                $directorUserId,
                $idType,
                $idNumber,
                $firstName,
                $middleName,
                $lastName,
                $secondLastName,
                $email,
                $password,
                $careerId,
                $career,
                $roleId,
                $ipAddress
            ): int {
                $profile = Profile::query()->create([
                    'career_id'        => $careerId,
                    'id_type'          => $idType,
                    'id_number'        => $idNumber,
                    'first_name'       => $firstName,
                    'middle_name'      => $middleName !== '' ? $middleName : null,
                    'last_name'        => $lastName,
                    'second_last_name' => $secondLastName !== '' ? $secondLastName : null,
                    'job_title'        => 'Coordinación Académica',
                ]);

                $username = $idType . $idNumber;
                if ($this->userDAO->findByUsername($username) !== null) {
                    $username = 'coord_' . $idNumber . '_' . random_int(10, 99);
                }

                $qrToken = hash('sha256', Str::random(40) . '|' . $username . '|' . microtime(true));

                $account = $this->userDAO->create([
                    'profile_id'    => $profile->id,
                    'username'      => $username,
                    'email'         => $email,
                    'password_hash' => Hash::make($password),
                    'qr_token'      => $qrToken,
                    'status'        => 'Approved',
                ]);

                DB::table('user_role')->insert([
                    'user_id'              => $account->id,
                    'role_id'              => $roleId,
                    'is_active'            => 1,
                    'credential_number'    => 'COORD-' . str_pad((string) $account->id, 4, '0', STR_PAD_LEFT),
                    'credential_issued_at' => now(),
                ]);

                if ($careerId !== null) {
                    $this->careerDAO->assignCoordinator($careerId, (int) $account->id);
                }

                $coordLabel = trim("{$firstName} {$lastName}") . " ({$idType}-{$idNumber})";
                $careerLabel = $career ? (string) $career->career_name : '';

                $this->auditLogDAO->log(
                    $directorUserId,
                    'DIRECTOR_REGISTER_COORDINATOR',
                    "Coordinador {$coordLabel} registrado" . ($careerLabel !== '' ? " y asignado a {$careerLabel}" : ''),
                    $ipAddress
                );

                return (int) $account->id;
            });

            return [
                'ok'             => true,
                'message'        => 'Coordinador registrado correctamente.',
                'coordinator_id' => $coordinatorId,
            ];
        } catch (\Throwable $e) {
            return [
                'ok'      => false,
                'message' => 'No se pudo registrar el coordinador: ' . $e->getMessage(),
            ];
        }
    }

    public function deactivateCoordinator(int $directorUserId, int $coordinatorId, string $ipAddress): array
    {
        $account = $this->userDAO->findWithProfile($coordinatorId);
        if (! $account) {
            return ['ok' => false, 'message' => 'El coordinador indicado no existe.'];
        }

        if ($coordinatorId === $directorUserId) {
            return ['ok' => false, 'message' => 'No puedes desactivar tu propia cuenta desde este panel.'];
        }

        $roleId = $this->roleDAO->findRoleIdByName('Academic Coordinator')
            ?? $this->roleDAO->findRoleIdByName('Coordinator');

        $coordName = $this->formatUserDisplayName($account);

        try {
            DB::transaction(function () use ($account, $coordinatorId, $roleId): void {
                if ($roleId !== null) {
                    DB::table('user_role')
                        ->where('user_id', $coordinatorId)
                        ->where('role_id', $roleId)
                        ->update(['is_active' => 0]);
                }

                $hasOtherActiveRole = DB::table('user_role')
                    ->where('user_id', $coordinatorId)
                    ->where('is_active', 1)
                    ->exists();

                if (! $hasOtherActiveRole) {
                    $account->status = 'Inactive';
                    $account->save();
                }

                Career::query()
                    ->where('coordinator_id', $coordinatorId)
                    ->update(['coordinator_id' => null]);

                if ($account->profile) {
                    $account->profile->career_id = null;
                    $account->profile->save();
                }
            });

            $this->auditLogDAO->log(
                $directorUserId,
                'DIRECTOR_DEACTIVATE_COORDINATOR',
                "Coordinador {$coordName} desactivado",
                $ipAddress
            );

            return ['ok' => true, 'message' => 'Coordinador desactivado correctamente.'];
        } catch (\Throwable $e) {
            return [
                'ok'      => false,
                'message' => 'No se pudo desactivar el coordinador: ' . $e->getMessage(),
            ];
        }
    }

    public function activateCoordinator(int $directorUserId, int $coordinatorId, string $ipAddress): array
    {
        $account = $this->userDAO->findWithProfile($coordinatorId);
        if (! $account) {
            return ['ok' => false, 'message' => 'El coordinador indicado no existe.'];
        }

        $roleId = $this->roleDAO->findRoleIdByName('Academic Coordinator')
            ?? $this->roleDAO->findRoleIdByName('Coordinator');

        if ($roleId === null) {
            return ['ok' => false, 'message' => 'No se encontró el rol de Coordinador Académico en el sistema.'];
        }

        $coordName = $this->formatUserDisplayName($account);

        try {
            DB::transaction(function () use ($account, $coordinatorId, $roleId): void {
                $existsPivot = DB::table('user_role')
                    ->where('user_id', $coordinatorId)
                    ->where('role_id', $roleId)
                    ->exists();

                if ($existsPivot) {
                    DB::table('user_role')
                        ->where('user_id', $coordinatorId)
                        ->where('role_id', $roleId)
                        ->update(['is_active' => 1]);
                } else {
                    DB::table('user_role')->insert([
                        'user_id'              => $coordinatorId,
                        'role_id'              => $roleId,
                        'is_active'            => 1,
                        'credential_number'    => 'COORD-' . str_pad((string) $coordinatorId, 4, '0', STR_PAD_LEFT),
                        'credential_issued_at' => now(),
                    ]);
                }

                $account->status = 'Approved';
                $account->save();
            });

            $this->auditLogDAO->log(
                $directorUserId,
                'DIRECTOR_ACTIVATE_COORDINATOR',
                "Coordinador {$coordName} activado",
                $ipAddress
            );

            return ['ok' => true, 'message' => 'Coordinador activado correctamente.'];
        } catch (\Throwable $e) {
            return [
                'ok'      => false,
                'message' => 'No se pudo activar el coordinador: ' . $e->getMessage(),
            ];
        }
    }

    public function assignCoordinator(int $directorUserId, int $careerId, ?int $coordinatorId, string $ipAddress): array
    {
        $career = $this->careerDAO->findById($careerId);
        if (! $career) {
            return ['ok' => false, 'message' => 'La carrera indicada no existe.'];
        }

        $careerName = (string) $career->career_name;
        $previousCoordinatorId = $career->coordinator_id ? (int) $career->coordinator_id : null;

        if ($coordinatorId === null) {
            $prevCoordName = $previousCoordinatorId !== null
                ? $this->formatUserDisplayName($this->userDAO->findWithProfile($previousCoordinatorId))
                : 'coordinador anterior';

            try {
                DB::transaction(function () use ($career, $careerId, $previousCoordinatorId): void {
                    $career->coordinator_id = null;
                    $career->save();

                    if ($previousCoordinatorId !== null) {
                        $prevAccount = $this->userDAO->findWithProfile($previousCoordinatorId);
                        if ($prevAccount?->profile && (int) $prevAccount->profile->career_id === $careerId) {
                            $prevAccount->profile->career_id = null;
                            $prevAccount->profile->save();
                        }
                    }
                });

                $this->auditLogDAO->log(
                    $directorUserId,
                    'DIRECTOR_REMOVE_COORDINATOR',
                    "{$prevCoordName} removido de {$careerName}",
                    $ipAddress
                );

                return ['ok' => true, 'message' => 'Coordinador eliminado de la carrera correctamente.'];
            } catch (\Throwable $e) {
                return [
                    'ok'      => false,
                    'message' => 'No se pudo quitar el coordinador: ' . $e->getMessage(),
                ];
            }
        }

        $coordinatorAccount = $this->userDAO->findWithProfile($coordinatorId);
        if (! $coordinatorAccount || ! $coordinatorAccount->isActive()) {
            return ['ok' => false, 'message' => 'La cuenta del coordinador no está activa o aprobada.'];
        }

        if (! $this->userDAO->isActiveCoordinator($coordinatorId)) {
            return ['ok' => false, 'message' => 'El usuario seleccionado no tiene el rol de Coordinador Académico activo.'];
        }

        if (! $this->careerDAO->assignCoordinator($careerId, $coordinatorId)) {
            return ['ok' => false, 'message' => 'No fue posible actualizar el coordinador de la carrera.'];
        }

        $coordName = $this->formatUserDisplayName($coordinatorAccount);

        $this->auditLogDAO->log(
            $directorUserId,
            'DIRECTOR_ASSIGN_COORDINATOR',
            "{$careerName} asignada a {$coordName}",
            $ipAddress
        );

        return ['ok' => true, 'message' => 'Coordinador asignado correctamente a la carrera.'];
    }

    public function registerCareer(int $directorUserId, array $data, string $ipAddress): array
    {
        $code = strtoupper(trim((string) ($data['career_code'] ?? '')));
        $name = trim((string) ($data['career_name'] ?? ''));
        $coordinatorId = ! empty($data['coordinator_id']) ? (int) $data['coordinator_id'] : null;

        if ($code === '' || $name === '') {
            return ['ok' => false, 'message' => 'El código y el nombre de la carrera son obligatorios.'];
        }

        if ($this->careerDAO->findByCode($code) !== null) {
            return ['ok' => false, 'message' => 'Ya existe una carrera con ese código.'];
        }

        $coordName = null;
        if ($coordinatorId !== null) {
            if (! $this->userDAO->isActiveCoordinator($coordinatorId)) {
                return ['ok' => false, 'message' => 'El coordinador seleccionado no está activo.'];
            }
            $coordName = $this->formatUserDisplayName($this->userDAO->findWithProfile($coordinatorId));
        }

        try {
            $career = Career::query()->create([
                'career_code'    => $code,
                'career_name'    => $name,
                'coordinator_id' => $coordinatorId,
            ]);

            $this->auditLogDAO->log(
                $directorUserId,
                'DIRECTOR_REGISTER_CAREER',
                "Carrera {$name} ({$code}) registrada" . ($coordName ? " con coordinador {$coordName}" : ''),
                $ipAddress
            );

            return [
                'ok'      => true,
                'message' => 'Carrera registrada correctamente.',
                'career'  => [
                    'id'             => (int) $career->id,
                    'codigo'         => (string) $career->career_code,
                    'nombre'         => (string) $career->career_name,
                    'coordinador_id' => $career->coordinator_id ? (int) $career->coordinator_id : null,
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'ok'      => false,
                'message' => 'No se pudo registrar la carrera: ' . $e->getMessage(),
            ];
        }
    }

    private function formatUserDisplayName(?UserAccount $account): string
    {
        if (! $account) {
            return 'Usuario';
        }

        $profile = $account->profile;
        $fullName = $profile
            ? trim(implode(' ', array_filter([
                $profile->first_name,
                $profile->last_name,
            ])))
            : '';

        $base = $fullName !== '' ? $fullName : (string) ($account->username ?? $account->email ?? 'Usuario');
        $cedula = $profile && ! empty($profile->id_number)
            ? (($profile->id_type ?: 'V') . '-' . $profile->id_number)
            : '';

        return $cedula !== '' ? "{$base} ({$cedula})" : $base;
    }

    private function getCoordinatorsCatalog(): array
    {
        $roleIds = DB::table('system_role')
            ->whereIn('role_name', ['Academic Coordinator', 'Coordinator'])
            ->pluck('id')
            ->all();

        if (empty($roleIds)) {
            return [];
        }

        $rows = DB::table('user_account as ua')
            ->join('user_role as ur', 'ur.user_id', '=', 'ua.id')
            ->leftJoin('profile as p', 'p.id', '=', 'ua.profile_id')
            ->whereIn('ur.role_id', $roleIds)
            ->select([
                'ua.id',
                'ua.username',
                'ua.status',
                'ur.is_active as role_active',
                'p.first_name',
                'p.last_name',
                'p.id_type',
                'p.id_number',
            ])
            ->orderBy('p.first_name')
            ->orderBy('p.last_name')
            ->get()
            ->unique('id');

        $list = [];
        foreach ($rows as $row) {
            $fullName = trim((string) (($row->first_name ?? '') . ' ' . ($row->last_name ?? '')));
            $baseLabel = $fullName !== '' ? $fullName : (string) $row->username;
            $cedula = preg_replace('/\D+/', '', (string) ($row->id_number ?? ''));
            $prefix = (string) ($row->id_type ?: 'V');
            $label = $cedula !== '' ? "{$baseLabel} ({$prefix}-{$cedula})" : $baseLabel;
            $isActive = ((string) $row->status === 'Approved') && ((int) $row->role_active === 1);

            $list[] = [
                'id'        => (int) $row->id,
                'nombre'    => Sanitizer::clean($label) ?? '',
                'is_active' => $isActive,
            ];
        }

        return $list;
    }

    private function buildDirectorProfileData(?UserAccount $account, ?Profile $profile, int $userId): array
    {
        $roles = $this->roleDAO->activeRolesForUser($userId);
        $directorRole = null;
        foreach ($roles as $role) {
            if (($role->role_name ?? '') === 'Director') {
                $directorRole = $role;
                break;
            }
        }
        $directorRole ??= $roles->first();

        $fullName = $profile
            ? trim(implode(' ', array_filter([
                $profile->first_name,
                $profile->middle_name,
                $profile->last_name,
                $profile->second_last_name,
            ])))
            : ($account?->username ?? 'Director UNEFA');

        $idType = Sanitizer::clean((string) ($profile?->id_type ?? 'V')) ?: 'V';
        $idNumber = preg_replace('/\D+/', '', (string) ($profile?->id_number ?? '0'));

        return [
            'nombre'       => Sanitizer::clean($fullName) ?? 'Director UNEFA',
            'cedula'       => $idType . '-' . $idNumber,
            'departamento' => Sanitizer::clean((string) ($profile?->job_title ?? 'Dirección General de Núcleo')) ?? 'Dirección General de Núcleo',
            'subtitulo'    => 'Comando y Gestión Académica Institucional',
            'matricula'    => Sanitizer::clean((string) ($directorRole?->credential_number ?? ('DIR-' . $userId))) ?? ('DIR-' . $userId),
        ];
    }
}