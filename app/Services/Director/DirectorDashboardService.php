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
use App\Support\DirectorMessages;
use App\Support\Sanitizer;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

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

    /**
     * Normaliza los datos del dashboard: deduplica coordinadores y docentes activos.
     */
    public function normalizeDashboardData(array $data): array
    {
        if (isset($data['coordinadores']) && is_array($data['coordinadores'])) {
            $seenCoords = [];
            $data['coordinadores'] = array_values(array_filter(
                $data['coordinadores'],
                function ($coord) use (&$seenCoords) {
                    $id = (int) ($coord['id'] ?? 0);
                    if ($id <= 0 || isset($seenCoords[$id])) {
                        return false;
                    }
                    $seenCoords[$id] = true;
                    return true;
                }
            ));
        }

        if (isset($data['carreras']) && is_array($data['carreras'])) {
            foreach ($data['carreras'] as &$career) {
                if (isset($career['docentes_activos']) && is_array($career['docentes_activos'])) {
                    $seenTeachers = [];
                    $career['docentes_activos'] = array_values(array_filter(
                        $career['docentes_activos'],
                        function ($teacher) use (&$seenTeachers) {
                            $id = (int) ($teacher['id'] ?? 0);
                            $key = $id > 0
                                ? "id:{$id}"
                                : 'name:' . mb_strtolower(trim((string) ($teacher['nombre'] ?? '')));
                            if ($key === 'name:' || isset($seenTeachers[$key])) {
                                return false;
                            }
                            $seenTeachers[$key] = true;
                            return true;
                        }
                    ));
                }
            }
            unset($career);
        }

        return $data;
    }

    /**
     * Guarda la fotografía del carnet del director y actualiza profile.profile_picture.
     *
     * @return array{path: string, url: string}
     */
    public function storeCarnetPhoto(
        int $directorUserId,
        UploadedFile $photo,
        int $rotation = 0,
        string $ipAddress = ''
    ): array {
        $account = $this->userDAO->findWithProfile($directorUserId);
        abort_if($account === null || $account->profile === null, 404, 'Perfil de director no encontrado.');

        $extension = strtolower($photo->getClientOriginalExtension() ?: $photo->extension() ?: 'jpg');
        if (! in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
            $extension = 'jpg';
        }

        $fileName = 'carnet_director_' . $directorUserId . '_' . Str::uuid()->toString() . '.' . $extension;
        $storedPath = $photo->storeAs('carnets/director_' . $directorUserId, $fileName, 'public');

        if (! is_string($storedPath) || $storedPath === '') {
            throw new RuntimeException('No se pudo almacenar el archivo de fotografía.');
        }

        $previousPath = (string) ($account->profile->profile_picture ?? '');
        if ($previousPath !== '' && ! str_starts_with($previousPath, 'http')) {
            Storage::disk('public')->delete($previousPath);
        }

        $account->profile->profile_picture = $storedPath;
        $account->profile->save();

        $directorName = $this->formatUserDisplayName($account);
        $this->auditLogDAO->log(
            $directorUserId,
            'DIRECTOR_UPDATE_CARNET_PHOTO',
            "Fotografía de carnet actualizada para {$directorName}"
                . ($rotation !== 0 ? " (rotación {$rotation}°)" : ''),
            $ipAddress
        );

        return [
            'path' => $storedPath,
            'url'  => url(Storage::url($storedPath)),
        ];
    }

    public function getDashboardData(int $userId, array $filters = []): array
    {
        $account = $this->userDAO->findWithProfile($userId);
        $profile = $account?->profile;

        $allCareers = Career::query()->orderBy('id')->get();
        $careersByCoordinatorId = $allCareers
            ->filter(fn ($c) => ! empty($c->coordinator_id))
            ->groupBy(fn ($c) => (int) $c->coordinator_id);

        $coordinatorsCatalog = $this->getCoordinatorsCatalog($careersByCoordinatorId);
        $teachersCatalog = $this->getTeachersCatalog($careersByCoordinatorId);

        $coordinatorsMap = [];
        foreach ($coordinatorsCatalog as $coordItem) {
            $coordinatorsMap[(int) $coordItem['id']] = $coordItem;
        }

        $catalogCareers = [];
        foreach ($allCareers as $career) {
            $careerId = (int) $career->id;
            $coordId = $career->coordinator_id ? (int) $career->coordinator_id : null;
            $coordName = ($coordId !== null && isset($coordinatorsMap[$coordId]))
                ? (string) $coordinatorsMap[$coordId]['nombre']
                : 'Sin coordinador asignado';

            $catalogCareers[] = [
                'id'                 => $careerId,
                'codigo'             => Sanitizer::clean((string) $career->career_code) ?? '',
                'nombre'             => Sanitizer::clean((string) $career->career_name) ?? '',
                'coordinador_id'     => $coordId,
                'coordinador'        => Sanitizer::clean($coordName) ?? 'Sin coordinador asignado',
                'coordinador_activo' => $coordId !== null ? (bool) ($coordinatorsMap[$coordId]['is_active'] ?? false) : false,
            ];
        }

        $totalStaff = $this->userDAO->countActiveStaff();
        $totalStudents = UserAccount::query()
            ->join('user_role', 'user_role.user_id', '=', 'user_account.id')
            ->join('system_role', 'system_role.id', '=', 'user_role.role_id')
            ->where('user_account.status', 'Approved')
            ->where('user_role.is_active', 1)
            ->where('system_role.role_name', 'Student')
            ->distinct('user_account.id')
            ->count('user_account.id');

        $totalTeachers = UserAccount::query()
            ->join('user_role', 'user_role.user_id', '=', 'user_account.id')
            ->join('system_role', 'system_role.id', '=', 'user_role.role_id')
            ->where('user_account.status', 'Approved')
            ->where('user_role.is_active', 1)
            ->where('system_role.role_name', 'Teacher')
            ->distinct('user_account.id')
            ->count('user_account.id');

        $activeCoordinatorsCount = count(array_filter(
            $coordinatorsCatalog,
            fn ($c) => (bool) ($c['is_active'] ?? false)
        ));

        $requestedPeriodId = isset($filters['period_id']) && (int) $filters['period_id'] > 0
            ? (int) $filters['period_id']
            : null;

        $activePeriod = $requestedPeriodId !== null
            ? $this->periodDAO->findById($requestedPeriodId)
            : $this->periodDAO->active();

        $periodIsActive = $activePeriod !== null && (
            ! isset($activePeriod->is_active) || (bool) $activePeriod->is_active
        );

        if (! $activePeriod || ! $periodIsActive) {
            return [
                'director' => $this->buildDirectorProfileData($account, $profile, $userId),
                'periodo'  => [
                    'id'                => null,
                    'nombre'            => '',
                    'is_active'         => false,
                    'secciones_activas' => 0,
                    'tiene_actividad'   => false,
                ],
                'metricas' => [
                    'matricula_total'         => $totalStudents,
                    'estudiantes_registrados' => $totalStudents,
                    'profesores_activos'      => $totalTeachers,
                    'coordinadores_activos'   => $activeCoordinatorsCount,
                    'carreras_activas'        => count($catalogCareers),
                    'personal_activo'         => $totalStaff,
                    'asistencia_general'      => '0.0%',
                    'lecturas_qr'             => 0,
                ],
                'carreras'          => [],
                'catalogo_carreras' => $catalogCareers,
                'coordinadores'     => $coordinatorsCatalog,
                'profesores'        => $teachersCatalog,
            ];
        }

        $periodId = (int) $activePeriod->id;
        $periodName = Sanitizer::clean((string) ($activePeriod->period_name ?? '')) ?? '';

        $periodStats = $this->periodDAO->statistics($periodId);
        $attendanceRate = (float) ($periodStats['attendance_rate'] ?? 0.0);

        $periodSections = Section::query()->where('period_id', $periodId)->get();
        $periodSectionIds = $periodSections->pluck('id')->map(fn ($id) => (int) $id)->all();
        $hasPeriodActivity = count($periodSectionIds) > 0;

        $hasEnrollmentPeriodColumn = Schema::hasColumn('section_enrollment', 'period_id');

        $periodEnrollments = $hasPeriodActivity
            ? SectionEnrollment::query()
                ->whereIn('section_id', $periodSectionIds)
                ->when($hasEnrollmentPeriodColumn, fn ($q) => $q->where('period_id', $periodId))
                ->where(function ($q) {
                    $q->whereNull('status')->orWhereNotIn('status', ['Withdrawn', 'Rejected']);
                })
                ->get()
            : collect();

        $sectionsBySubject = $periodSections->groupBy('subject_id');
        $enrollmentsBySection = $periodEnrollments->groupBy('section_id');

        $careerIds = $allCareers->pluck('id')->map(fn ($id) => (int) $id)->all();
        $subjectsByCareer = ! empty($careerIds)
            ? Subject::query()
                ->whereIn('career_id', $careerIds)
                ->orderBy('semester')
                ->get()
                ->groupBy('career_id')
            : collect();

        $careerItems = [];

        foreach ($allCareers as $career) {
            $careerId = (int) $career->id;
            $careerSubjects = $subjectsByCareer->get($careerId, collect());
            $subjectIds = $careerSubjects->pluck('id')->all();

            $careerSections = collect();
            foreach ($subjectIds as $subjectId) {
                $careerSections = $careerSections->concat($sectionsBySubject->get($subjectId, collect()));
            }

            $careerSectionIds = $careerSections->pluck('id')->all();
            $hasCareerPeriodActivity = count($careerSectionIds) > 0;

            $careerStudentIds = [];
            $careerTeacherIds = [];
            foreach ($careerSections as $section) {
                if (! empty($section->teacher_id)) {
                    $careerTeacherIds[(int) $section->teacher_id] = true;
                }
                foreach ($enrollmentsBySection->get($section->id, collect()) as $enrollment) {
                    if (! empty($enrollment->student_id)) {
                        $careerStudentIds[(int) $enrollment->student_id] = true;
                    }
                }
            }

            $semestres = $hasCareerPeriodActivity
                ? $this->buildSemestersBreakdownFromCollections(
                    $careerSubjects,
                    $sectionsBySubject,
                    $enrollmentsBySection
                )
                : [];

            $coordId = $career->coordinator_id ? (int) $career->coordinator_id : null;
            $coordName = ($coordId !== null && isset($coordinatorsMap[$coordId]))
                ? (string) $coordinatorsMap[$coordId]['nombre']
                : 'Sin coordinador asignado';

            $careerItems[] = [
                'id'                 => $careerId,
                'codigo'             => Sanitizer::clean((string) $career->career_code) ?? '',
                'nombre'             => Sanitizer::clean((string) $career->career_name) ?? '',
                'coordinador_id'     => $coordId,
                'coordinador'        => Sanitizer::clean($coordName) ?? 'Sin coordinador asignado',
                'coordinador_activo' => $coordId !== null ? (bool) ($coordinatorsMap[$coordId]['is_active'] ?? false) : false,
                'is_active_period'   => $hasCareerPeriodActivity,
                'alumnos'            => count($careerStudentIds),
                'docentes'           => count($careerTeacherIds),
                'secciones'          => count($careerSectionIds),
                'porcentaje_base'    => $hasCareerPeriodActivity ? min(100, max(0, (int) round($attendanceRate))) : 0,
                'semestres'          => $semestres,
            ];
        }

        $qrTodayCount = $hasPeriodActivity
            ? $this->attendanceDAO->countQrAccessesByPeriod($periodId)
            : 0;

        return [
            'director' => $this->buildDirectorProfileData($account, $profile, $userId),
            'periodo'  => [
                'id'                => $periodId,
                'nombre'            => $periodName,
                'is_active'         => true,
                'secciones_activas' => count($periodSectionIds),
                'tiene_actividad'   => $hasPeriodActivity,
            ],
            'metricas' => [
                'matricula_total'         => $totalStudents,
                'estudiantes_registrados' => $totalStudents,
                'profesores_activos'      => $totalTeachers,
                'coordinadores_activos'   => $activeCoordinatorsCount,
                'carreras_activas'        => count($catalogCareers),
                'personal_activo'         => $totalStaff,
                'asistencia_general'      => $hasPeriodActivity
                    ? number_format($attendanceRate, 1, '.', '') . '%'
                    : '0.0%',
                'lecturas_qr'             => $qrTodayCount,
            ],
            'carreras'          => $careerItems,
            'catalogo_carreras' => $catalogCareers,
            'coordinadores'     => $coordinatorsCatalog,
            'profesores'        => $teachersCatalog,
        ];
    }

    private function buildSemestersBreakdownFromCollections(
        $subjects,
        $sectionsBySubject,
        $enrollmentsBySection
    ): array {
        if ($subjects->isEmpty()) {
            return [];
        }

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

            $subjectSections = $sectionsBySubject->get($subject->id, collect());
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
            return ['ok' => false, 'message' => DirectorMessages::ERR_FIELDS_REQUIRED];
        }

        if ($this->userDAO->findByEmail($email) !== null) {
            return ['ok' => false, 'message' => DirectorMessages::ERR_EMAIL_TAKEN];
        }

        if ($this->userDAO->findByIdNumber($idType, $idNumber) !== null) {
            return ['ok' => false, 'message' => DirectorMessages::ERR_ID_NUMBER_TAKEN];
        }

        $career = null;
        if ($careerId !== null) {
            $career = $this->careerDAO->findById($careerId);
            if ($career === null) {
                return ['ok' => false, 'message' => DirectorMessages::ERR_CAREER_ASSIGN_NOT_FOUND];
            }
            if (! empty($career->coordinator_id)) {
                return [
                    'ok'      => false,
                    'message' => sprintf(DirectorMessages::ERR_CAREER_ALREADY_HAS_COORD, $career->career_name),
                ];
            }
        }

        $roleId = $this->roleDAO->findRoleIdByName('Academic Coordinator')
            ?? $this->roleDAO->findRoleIdByName('Coordinator');

        if ($roleId === null) {
            return ['ok' => false, 'message' => DirectorMessages::ERR_ROLE_NOT_FOUND];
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
                    "Coordinador {$coordLabel} registrado"
                        . ($careerLabel !== '' ? " y asignado a {$careerLabel}" : ''),
                    $ipAddress
                );

                return (int) $account->id;
            });

            return [
                'ok'             => true,
                'message'        => DirectorMessages::COORDINATOR_REGISTERED,
                'coordinator_id' => $coordinatorId,
            ];
        } catch (\Throwable $e) {
            return [
                'ok'      => false,
                'message' => 'No se pudo registrar el coordinador: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Asigna el rol de Coordinador Académico a un profesor existente (conservando su rol docente)
     * y lo vincula a una carrera garantizando que cada carrera solo tenga un coordinador.
     */
    public function assignTeacherAsCoordinator(
        int $directorUserId,
        int $teacherId,
        int $careerId,
        string $ipAddress
    ): array {
        $teacherAccount = $this->userDAO->findWithProfile($teacherId);
        if (! $teacherAccount || ! $teacherAccount->isActive()) {
            return ['ok' => false, 'message' => DirectorMessages::ERR_TEACHER_NOT_ACTIVE];
        }

        $career = $this->careerDAO->findById($careerId);
        if (! $career) {
            return ['ok' => false, 'message' => DirectorMessages::ERR_CAREER_NOT_FOUND];
        }

        $teacherRoleId = $this->roleDAO->findRoleIdByName('Teacher');
        $hasTeacherRole = $teacherRoleId !== null && DB::table('user_role')
            ->where('user_id', $teacherId)
            ->where('role_id', $teacherRoleId)
            ->where('is_active', 1)
            ->exists();

        if (! $hasTeacherRole) {
            return ['ok' => false, 'message' => DirectorMessages::ERR_TEACHER_NO_TEACHER_ROLE];
        }

        $currentCoordId = $career->coordinator_id ? (int) $career->coordinator_id : null;
        if ($currentCoordId !== null && $currentCoordId !== $teacherId) {
            $currentCoordName = $this->formatUserDisplayName($this->userDAO->findWithProfile($currentCoordId));
            return [
                'ok'      => false,
                'message' => sprintf(
                    DirectorMessages::ERR_CAREER_ALREADY_HAS_COORD_NAME,
                    $career->career_name,
                    $currentCoordName
                ),
            ];
        }

        if ($currentCoordId === $teacherId) {
            return [
                'ok'      => false,
                'message' => sprintf(DirectorMessages::ERR_TEACHER_ALREADY_COORD, $career->career_name),
            ];
        }

        $coordRoleId = $this->roleDAO->findRoleIdByName('Academic Coordinator')
            ?? $this->roleDAO->findRoleIdByName('Coordinator');

        if ($coordRoleId === null) {
            return ['ok' => false, 'message' => DirectorMessages::ERR_ROLE_NOT_FOUND];
        }

        $teacherName = $this->formatUserDisplayName($teacherAccount);

        try {
            DB::transaction(function () use ($teacherAccount, $teacherId, $careerId, $coordRoleId): void {
                $existsPivot = DB::table('user_role')
                    ->where('user_id', $teacherId)
                    ->where('role_id', $coordRoleId)
                    ->exists();

                if ($existsPivot) {
                    DB::table('user_role')
                        ->where('user_id', $teacherId)
                        ->where('role_id', $coordRoleId)
                        ->update(['is_active' => 1]);
                } else {
                    DB::table('user_role')->insert([
                        'user_id'              => $teacherId,
                        'role_id'              => $coordRoleId,
                        'is_active'            => 1,
                        'credential_number'    => 'COORD-' . str_pad((string) $teacherId, 4, '0', STR_PAD_LEFT),
                        'credential_issued_at' => now(),
                    ]);
                }

                $this->careerDAO->assignCoordinator($careerId, $teacherId);

                if ($teacherAccount->profile) {
                    $teacherAccount->profile->career_id = $careerId;
                    $teacherAccount->profile->save();
                }
            });

            $this->auditLogDAO->log(
                $directorUserId,
                'DIRECTOR_ASSIGN_TEACHER_COORDINATOR',
                "Profesor {$teacherName} asignado como coordinador de {$career->career_name} (mantiene rol docente)",
                $ipAddress
            );

            return [
                'ok'      => true,
                'message' => sprintf(
                    DirectorMessages::TEACHER_ASSIGNED_COORDINATOR,
                    $teacherName,
                    $career->career_name
                ),
            ];
        } catch (\Throwable $e) {
            return [
                'ok'      => false,
                'message' => 'No se pudo asignar la coordinación al profesor: ' . $e->getMessage(),
            ];
        }
    }

    public function deactivateCoordinator(int $directorUserId, int $coordinatorId, string $ipAddress): array
    {
        $account = $this->userDAO->findWithProfile($coordinatorId);
        if (! $account) {
            return ['ok' => false, 'message' => DirectorMessages::ERR_COORDINATOR_NOT_FOUND];
        }

        if ($coordinatorId === $directorUserId) {
            return ['ok' => false, 'message' => DirectorMessages::ERR_CANNOT_DEACTIVATE_SELF];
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

            return ['ok' => true, 'message' => DirectorMessages::COORDINATOR_DEACTIVATED];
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
            return ['ok' => false, 'message' => DirectorMessages::ERR_COORDINATOR_NOT_FOUND];
        }

        $roleId = $this->roleDAO->findRoleIdByName('Academic Coordinator')
            ?? $this->roleDAO->findRoleIdByName('Coordinator');

        if ($roleId === null) {
            return ['ok' => false, 'message' => DirectorMessages::ERR_ROLE_NOT_FOUND];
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

            return ['ok' => true, 'message' => DirectorMessages::COORDINATOR_ACTIVATED];
        } catch (\Throwable $e) {
            return [
                'ok'      => false,
                'message' => 'No se pudo activar el coordinador: ' . $e->getMessage(),
            ];
        }
    }

    public function assignCoordinator(
        int $directorUserId,
        int $careerId,
        ?int $coordinatorId,
        string $ipAddress
    ): array {
        $career = $this->careerDAO->findById($careerId);
        if (! $career) {
            return ['ok' => false, 'message' => DirectorMessages::ERR_CAREER_NOT_FOUND];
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

                return ['ok' => true, 'message' => DirectorMessages::COORDINATOR_REMOVED_FROM_CAREER];
            } catch (\Throwable $e) {
                return [
                    'ok'      => false,
                    'message' => 'No se pudo quitar el coordinador: ' . $e->getMessage(),
                ];
            }
        }

        $coordinatorAccount = $this->userDAO->findWithProfile($coordinatorId);
        if (! $coordinatorAccount || ! $coordinatorAccount->isActive()) {
            return ['ok' => false, 'message' => DirectorMessages::ERR_COORDINATOR_INACTIVE];
        }

        if (! $this->userDAO->isActiveCoordinator($coordinatorId)) {
            return ['ok' => false, 'message' => DirectorMessages::ERR_USER_NOT_COORDINATOR];
        }

        if (! $this->careerDAO->assignCoordinator($careerId, $coordinatorId)) {
            return ['ok' => false, 'message' => DirectorMessages::ERR_ASSIGN_COORDINATOR_FAILED];
        }

        $coordName = $this->formatUserDisplayName($coordinatorAccount);

        $this->auditLogDAO->log(
            $directorUserId,
            'DIRECTOR_ASSIGN_COORDINATOR',
            "{$careerName} asignada a {$coordName}",
            $ipAddress
        );

        return ['ok' => true, 'message' => DirectorMessages::COORDINATOR_ASSIGNED];
    }

    public function registerCareer(int $directorUserId, array $data, string $ipAddress): array
    {
        $code = strtoupper(trim((string) ($data['career_code'] ?? '')));
        $name = trim((string) ($data['career_name'] ?? ''));
        $coordinatorId = ! empty($data['coordinator_id']) ? (int) $data['coordinator_id'] : null;

        if ($code === '' || $name === '') {
            return ['ok' => false, 'message' => DirectorMessages::ERR_CAREER_FIELDS_REQUIRED];
        }

        if ($this->careerDAO->findByCode($code) !== null) {
            return ['ok' => false, 'message' => DirectorMessages::ERR_CAREER_CODE_TAKEN];
        }

        $coordName = null;
        if ($coordinatorId !== null) {
            if (! $this->userDAO->isActiveCoordinator($coordinatorId)) {
                return ['ok' => false, 'message' => DirectorMessages::ERR_CAREER_COORD_NOT_ACTIVE];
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
                "Carrera {$name} ({$code}) registrada"
                    . ($coordName ? " con coordinador {$coordName}" : ''),
                $ipAddress
            );

            return [
                'ok'      => true,
                'message' => DirectorMessages::CAREER_REGISTERED,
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

    private function getCoordinatorsCatalog($careersByCoordinatorId = null): array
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
            $coordId = (int) $row->id;
            $fullName = trim((string) (($row->first_name ?? '') . ' ' . ($row->last_name ?? '')));
            $baseLabel = $fullName !== '' ? $fullName : (string) $row->username;
            $cedula = preg_replace('/\D+/', '', (string) ($row->id_number ?? ''));
            $prefix = (string) ($row->id_type ?: 'V');
            $label = $cedula !== '' ? "{$baseLabel} ({$prefix}-{$cedula})" : $baseLabel;
            $isActive = ((string) $row->status === 'Approved') && ((int) $row->role_active === 1);

            $assignedCareers = $careersByCoordinatorId?->get($coordId, collect()) ?? collect();
            $careerNames = $assignedCareers->map(fn ($c) => (string) $c->career_name)->values()->all();
            $firstCareerId = $assignedCareers->first()?->id ? (int) $assignedCareers->first()->id : null;

            $list[] = [
                'id'        => $coordId,
                'nombre'    => Sanitizer::clean($label) ?? '',
                'is_active' => $isActive,
                'career_id' => $firstCareerId,
                'carreras'  => $careerNames,
            ];
        }

        return $list;
    }

    private function getTeachersCatalog($careersByCoordinatorId = null): array
    {
        $teacherRoleId = DB::table('system_role')
            ->where('role_name', 'Teacher')
            ->value('id');

        if (! $teacherRoleId) {
            return [];
        }

        $rows = DB::table('user_account as ua')
            ->join('user_role as ur', 'ur.user_id', '=', 'ua.id')
            ->leftJoin('profile as p', 'p.id', '=', 'ua.profile_id')
            ->where('ur.role_id', $teacherRoleId)
            ->where('ur.is_active', 1)
            ->where('ua.status', 'Approved')
            ->select([
                'ua.id',
                'ua.username',
                'ua.email',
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
            $teacherId = (int) $row->id;
            $fullName = trim((string) (($row->first_name ?? '') . ' ' . ($row->last_name ?? '')));
            $baseLabel = $fullName !== '' ? $fullName : (string) $row->username;
            $cedula = preg_replace('/\D+/', '', (string) ($row->id_number ?? ''));
            $prefix = (string) ($row->id_type ?: 'V');
            $cedulaLabel = $cedula !== '' ? "{$prefix}-{$cedula}" : '';

            $activeRoles = DB::table('user_role as ur2')
                ->join('system_role as sr2', 'sr2.id', '=', 'ur2.role_id')
                ->where('ur2.user_id', $teacherId)
                ->where('ur2.is_active', 1)
                ->pluck('sr2.role_name')
                ->values()
                ->all();

            $assignedCareers = $careersByCoordinatorId?->get($teacherId, collect()) ?? collect();
            $careerNames = $assignedCareers->map(fn ($c) => (string) $c->career_name)->values()->all();

            $list[] = [
                'id'             => $teacherId,
                'nombre'         => Sanitizer::clean($baseLabel) ?? '',
                'cedula'         => Sanitizer::clean($cedulaLabel) ?? '',
                'email'          => Sanitizer::clean((string) ($row->email ?? '')) ?? '',
                'roles'          => $activeRoles,
                'is_coordinator' => in_array('Academic Coordinator', $activeRoles, true)
                    || in_array('Coordinator', $activeRoles, true),
                'carreras'       => $careerNames,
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
        $rawPhoto = trim((string) ($profile?->profile_picture ?? ''));
        $photoUrl = null;
        if ($rawPhoto !== '') {
            $photoUrl = str_starts_with($rawPhoto, 'http')
                ? $rawPhoto
                : url(Storage::url(ltrim($rawPhoto, '/')));
        }

        return [
            'nombre'          => Sanitizer::clean($fullName) ?? 'Director UNEFA',
            'cedula'          => $idType . '-' . $idNumber,
            'departamento'    => Sanitizer::clean((string) ($profile?->job_title ?? 'Dirección General de Núcleo'))
                ?? 'Dirección General de Núcleo',
            'subtitulo'       => 'Comando y Gestión Académica Institucional',
            'matricula'       => Sanitizer::clean((string) ($directorRole?->credential_number ?? ('DIR-' . $userId)))
                ?? ('DIR-' . $userId),
            'qr_token'        => Sanitizer::clean((string) ($account?->qr_token ?? '')) ?? '',
            'foto'            => Sanitizer::clean($rawPhoto) ?? '',
            'profile_picture' => Sanitizer::clean($rawPhoto) ?? '',
            'photo_url'       => $photoUrl,
        ];
    }
}