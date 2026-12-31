<?php

namespace App\Services\Coordinator;

use App\DAO\Contracts\ProfileDAOInterface;
use App\DAO\Contracts\SectionDAOInterface;
use App\DAO\Contracts\TeacherSubjectDAOInterface;
use App\DAO\Contracts\UserAccountDAOInterface;
use App\Support\Coordinator\CoordinatorMessages;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TeacherService
{
    public function __construct(
        private readonly UserAccountDAOInterface $userAccountDAO,
        private readonly ProfileDAOInterface $profileDAO,
        private readonly TeacherSubjectDAOInterface $teacherSubjectDAO,
        private readonly SectionDAOInterface $sectionDAO,
        private readonly SectionService $sectionService,
        private readonly ScheduleService $scheduleService,
    ) {}

    public function listForCareer(int $careerId): array
    {
        return $this->userAccountDAO->teachersByCareer($careerId)->map(function ($row) {
            $fullName = trim(implode(' ', array_filter([
                $row->first_name ?? null,
                $row->last_name ?? null,
            ])));

            $isActive = (int) ($row->is_active ?? 1) === 1
                && !in_array(strtolower((string) ($row->status ?? 'active')), ['inactive', 'suspended'], true);

            return [
                'id'                => (int) $row->id,
                'full_name'         => $fullName !== '' ? $fullName : (string) ($row->username ?? ('Docente #' . $row->id)),
                'cedula'            => (string) ($row->id_number ?? ''),
                'email'             => (string) ($row->email ?? ''),
                'is_active'         => $isActive,
                'status'            => $isActive ? 'Active' : 'Inactive',
                'assigned_sections' => [],
            ];
        })->values()->all();
    }

    public function listOtherCareerTeachers(int $careerId): array
    {
        return $this->userAccountDAO->teachersFromOtherCareers($careerId)->map(function ($row) {
            $fullName = trim(implode(' ', array_filter([
                $row->first_name ?? null,
                $row->last_name ?? null,
            ])));

            $isActive = (int) ($row->is_active ?? 1) === 1
                && !in_array(strtolower((string) ($row->status ?? 'active')), ['inactive', 'suspended'], true);

            return [
                'id'                => (int) $row->id,
                'full_name'         => $fullName !== '' ? $fullName : (string) ($row->username ?? ('Docente #' . $row->id)),
                'cedula'            => (string) ($row->id_number ?? ''),
                'email'             => (string) ($row->email ?? ''),
                'is_active'         => $isActive,
                'status'            => $isActive ? 'Active' : 'Inactive',
                'career_id'         => (int) ($row->career_id ?? 0),
                'assigned_sections' => [],
            ];
        })->values()->all();
    }

    public function candidates(int $careerId): array
    {
        $mapUser = function ($row, string $defaultRole) {
            $fullName = trim(implode(' ', array_filter([
                $row->first_name ?? null,
                $row->middle_name ?? null,
                $row->last_name ?? null,
                $row->second_last_name ?? null,
            ])));

            $prefix = strtoupper((string) ($row->id_type ?? 'V'));
            $number = trim((string) ($row->id_number ?? ''));
            $cedula = $number !== '' ? "{$prefix}-{$number}" : 'Sin cedula';

            $isActive = !in_array(strtolower((string) ($row->status ?? 'active')), ['inactive', 'suspended'], true);

            return [
                'id'         => (int) $row->id,
                'full_name'  => $fullName !== '' ? $fullName : 'Usuario #' . $row->id,
                'cedula'     => $cedula,
                'email'      => (string) ($row->email ?? ''),
                'role'       => $defaultRole,
                'is_active'  => $isActive,
                'career_ids' => !empty($row->career_id) ? [(int) $row->career_id] : [],
            ];
        };

        $coordinators = $this->userAccountDAO->coordinatorsWithProfile()
            ->map(fn ($r) => $mapUser($r, 'Coordinador'))->values();
        $directors = $this->userAccountDAO->directorsWithProfile()
            ->map(fn ($r) => $mapUser($r, 'Director'))->values();
        $students = $this->userAccountDAO->studentsByCareer($careerId)
            ->map(fn ($r) => $mapUser($r, 'Estudiante'))->values();

        return [
            'ok'           => true,
            'coordinators' => $coordinators,
            'directors'    => $directors,
            'students'     => $students,
        ];
    }

    public function create(int $careerId, array $data, int $actorId): array
    {
        $cleanName   = trim($data['full_name']);
        $cleanCedula = preg_replace('/\D+/', '', (string) $data['cedula']) ?: trim($data['cedula']);
        $cleanEmail  = strtolower(trim($data['email']));

        if ($this->userAccountDAO->findByEmail($cleanEmail) !== null) {
            return ['ok' => false, 'message' => CoordinatorMessages::EMAIL_ALREADY_EXISTS, 'status' => 422];
        }

        $existingProfile = $this->profileDAO->findByIdNumber('V', $cleanCedula);
        if ($existingProfile !== null) {
            $alreadyLinked = Schema::hasColumn('user_account', 'profile_id')
                && DB::table('user_account')->where('profile_id', $existingProfile->id)->exists();
            if ($alreadyLinked) {
                return [
                    'ok'      => false,
                    'message' => sprintf(CoordinatorMessages::CEDULA_ALREADY_EXISTS, $cleanCedula),
                    'status'  => 422,
                ];
            }
        }

        $createdId = DB::transaction(function () use (
            $cleanName, $cleanCedula, $cleanEmail, $data, $careerId, $existingProfile
        ) {
            $parts = preg_split('/\s+/', $cleanName) ?: [$cleanName];
            $firstName = $parts[0] ?? $cleanName;
            $lastName = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '';

            $profileId = null;
            if (Schema::hasTable('profile')) {
                if ($existingProfile) {
                    $profileId = (int) $existingProfile->id;
                    $updateProfile = [];
                    if (Schema::hasColumn('profile', 'first_name') && empty($existingProfile->first_name)) $updateProfile['first_name'] = $firstName;
                    if (Schema::hasColumn('profile', 'last_name') && empty($existingProfile->last_name)) $updateProfile['last_name'] = $lastName;
                    if (Schema::hasColumn('profile', 'career_id') && empty($existingProfile->career_id)) $updateProfile['career_id'] = $careerId;
                    if (Schema::hasColumn('profile', 'job_title') && empty($existingProfile->job_title)) $updateProfile['job_title'] = 'Profesor';
                    if (Schema::hasColumn('profile', 'updated_at')) $updateProfile['updated_at'] = now();
                    if (!empty($updateProfile)) {
                        DB::table('profile')->where('id', $profileId)->update($updateProfile);
                    }
                } else {
                    $profilePayload = [];
                    if (Schema::hasColumn('profile', 'first_name')) $profilePayload['first_name'] = $firstName;
                    if (Schema::hasColumn('profile', 'last_name')) $profilePayload['last_name'] = $lastName;
                    if (Schema::hasColumn('profile', 'id_type')) $profilePayload['id_type'] = 'V';
                    if (Schema::hasColumn('profile', 'id_number')) $profilePayload['id_number'] = $cleanCedula;
                    if (Schema::hasColumn('profile', 'career_id')) $profilePayload['career_id'] = $careerId;
                    if (Schema::hasColumn('profile', 'job_title')) $profilePayload['job_title'] = 'Profesor';
                    if (Schema::hasColumn('profile', 'created_at')) $profilePayload['created_at'] = now();
                    if (Schema::hasColumn('profile', 'updated_at')) $profilePayload['updated_at'] = now();
                    if (!empty($profilePayload)) {
                        $profileId = DB::table('profile')->insertGetId($profilePayload);
                    }
                }
            }

            if ($profileId === null && Schema::hasColumn('user_account', 'profile_id')) {
                throw new \RuntimeException('No se pudo crear ni resolver el perfil asociado para el profesor.');
            }

            $baseUsername = Str::slug($firstName . '.' . $cleanCedula, '.');
            if ($baseUsername === '') {
                $baseUsername = 'prof.' . $cleanCedula;
            }
            $username = $baseUsername;
            if (Schema::hasColumn('user_account', 'username') && $this->userAccountDAO->usernameExists($username)) {
                $username = $baseUsername . '.' . rand(10, 99);
            }

            $accountPayload = [];
            if (Schema::hasColumn('user_account', 'username')) $accountPayload['username'] = $username;
            if (Schema::hasColumn('user_account', 'email')) $accountPayload['email'] = $cleanEmail;
            if (Schema::hasColumn('user_account', 'password_hash')) $accountPayload['password_hash'] = Hash::make($data['password']);
            if (Schema::hasColumn('user_account', 'qr_token')) $accountPayload['qr_token'] = $this->generateUniqueQrToken();
            if (Schema::hasColumn('user_account', 'status')) $accountPayload['status'] = 'Approved';
            if ($profileId !== null && Schema::hasColumn('user_account', 'profile_id')) $accountPayload['profile_id'] = $profileId;
            if (Schema::hasColumn('user_account', 'created_at')) $accountPayload['created_at'] = now();
            if (Schema::hasColumn('user_account', 'updated_at')) $accountPayload['updated_at'] = now();

            $accountId = (int) DB::table('user_account')->insertGetId($accountPayload);

            $this->userAccountDAO->upsertTeacherRole($accountId, $this->generateUniqueCredentialNumber($cleanCedula));

            return $accountId;
        });

        return [
            'ok'         => true,
            'reset_form' => true,
            'message'    => CoordinatorMessages::TEACHER_CREATED,
            'data'       => [
                'id'                => $createdId ? (string) $createdId : uniqid('prof_', true),
                'full_name'         => $cleanName,
                'cedula'            => $cleanCedula,
                'email'             => $cleanEmail,
                'is_active'         => true,
                'assigned_sections' => [],
            ],
            'status'     => 201,
        ];
    }

    public function assignUserAsTeacher(int $userId, int $careerId): array
    {
        $targetUser = $this->userAccountDAO->findById($userId);
        if ($targetUser === null) {
            return ['ok' => false, 'message' => CoordinatorMessages::USER_NOT_FOUND, 'status' => 404];
        }

        if ($this->userAccountDAO->findRoleByName(['Teacher', 'Professor', 'Docente']) === null) {
            return ['ok' => false, 'message' => CoordinatorMessages::TEACHER_ROLE_NOT_FOUND, 'status' => 422];
        }

        $profileRow = $targetUser->profile_id ? $this->userAccountDAO->findWithProfileById($userId) : null;
        $cedula = (string) ($profileRow->id_number ?? $userId);

        DB::transaction(function () use ($userId, $cedula, $careerId, $targetUser) {
            $this->userAccountDAO->upsertTeacherRole($userId, $this->generateUniqueCredentialNumber($cedula));
            if ($targetUser->profile_id) {
                $this->userAccountDAO->assignCareerIfNull((int) $targetUser->profile_id, $careerId);
            }
        });

        return [
            'ok'      => true,
            'message' => CoordinatorMessages::TEACHER_ASSIGNED_ROLE,
            'user_id' => $userId,
            'status'  => 200,
        ];
    }

    public function toggleStatus(int $teacherId, bool $isActive, int $careerId, int $actorId): array
    {
        $teacherAccount = $this->userAccountDAO->findById($teacherId);
        if ($teacherAccount === null) {
            return ['ok' => false, 'message' => CoordinatorMessages::TEACHER_NOT_FOUND, 'status' => 404];
        }

        $this->userAccountDAO->updateStatusAndRoles(
            $teacherId,
            $isActive ? 'Approved' : 'Inactive',
            $isActive
        );

        $reassignedCount = 0;
        if (!$isActive) {
            $sections = $this->sectionDAO->activeSectionsByTeacher($teacherId, (int) ($this->sectionDAO->sectionsByCareer($careerId, 0)->first()->period_id ?? 0));
            // Reasignación por sección afectada
            try {
                $affected = DB::table('section')->where('teacher_id', $teacherId)->get();
                foreach ($affected as $sec) {
                    try {
                        $this->sectionDAO->updateTeacher((int) $sec->id, null);
                    } catch (\Illuminate\Database\QueryException $e) {
                        $replacementId = $this->findReplacementFor($sec, $careerId, $teacherId);
                        if ($replacementId !== null) {
                            $this->sectionDAO->updateTeacher((int) $sec->id, $replacementId);
                            $reassignedCount++;
                        }
                    }
                }
            } catch (\Throwable) {
                // fallback silencioso
            }
        }

        $message = $isActive
            ? CoordinatorMessages::TEACHER_ACTIVATED
            : ($reassignedCount > 0
                ? sprintf(CoordinatorMessages::TEACHER_DEACTIVATED_REASSIGN, $reassignedCount)
                : CoordinatorMessages::TEACHER_DEACTIVATED);

        return [
            'ok'         => true,
            'message'    => $message,
            'teacher_id' => $teacherId,
            'is_active'  => $isActive,
            'status'     => 200,
        ];
    }

    private function findReplacementFor(object $sec, int $careerId, int $excludeTeacherId): ?int
    {
        $periodId = (int) ($sec->period_id ?? 1);
        $slots = $this->scheduleService->slotsForSection((int) $sec->id, $sec);
        $candidates = $this->userAccountDAO->teachersByCareer($careerId);

        foreach ($candidates as $cand) {
            $candId = (int) $cand->id;
            $isActive = (int) ($cand->is_active ?? 1) === 1
                && !in_array(strtolower((string) ($cand->status ?? 'active')), ['inactive', 'suspended'], true);
            if ($candId === $excludeTeacherId || !$isActive) continue;

            $conflicts = array_filter(
                $this->scheduleService->findConflicts(
                    periodId: $periodId,
                    teacherId: $candId,
                    sectionName: '',
                    classroom: '',
                    proposedSlots: $slots,
                    ignoreSectionId: (int) $sec->id
                ),
                fn ($msg) => str_starts_with($msg, 'Choque de profesor')
            );

            if (empty($conflicts)) {
                return $candId;
            }
        }

        return null;
    }

    private function generateUniqueQrToken(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $token = 'UNEFA-QR-' . strtoupper(Str::random(24));
            if (!Schema::hasColumn('user_account', 'qr_token')) {
                return $token;
            }
            if (!DB::table('user_account')->where('qr_token', $token)->exists()) {
                return $token;
            }
        }
        return 'UNEFA-QR-' . strtoupper(Str::random(32));
    }

    private function generateUniqueCredentialNumber(string $cedula): string
    {
        $base = 'UNEFA-DOC-' . substr($cedula, 0, 8);
        if (!Schema::hasTable('user_role') || !Schema::hasColumn('user_role', 'credential_number')) {
            return $base;
        }

        if (!DB::table('user_role')->where('credential_number', $base)->exists()) {
            return $base;
        }

        for ($i = 0; $i < 10; $i++) {
            $candidate = $base . '-' . strtoupper(Str::random(4));
            if (!DB::table('user_role')->where('credential_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $base . '-' . strtoupper(Str::random(8));
    }
}