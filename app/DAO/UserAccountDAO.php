<?php

namespace App\DAO;

use App\DAO\Contracts\UserAccountDAOInterface;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\SectionEnrollment;
use App\Models\UserAccount;
use App\Support\Sanitizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserAccountDAO implements UserAccountDAOInterface
{
    /* ============================================================
     * BÚSQUEDAS BASE
     * ============================================================ */

    public function findById(int $id): ?UserAccount
    {
        return UserAccount::find($id);
    }

    public function findByUsername(string $username): ?UserAccount
    {
        $username = Sanitizer::clean($username);
        if (!$username) return null;

        return UserAccount::where('username', $username)->first();
    }

    public function findByEmail(string $email): ?UserAccount
    {
        $email = strtolower(trim((string) $email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return null;

        return UserAccount::where('email', $email)->first();
    }

    public function findByIdNumber(string $idType, string $idNumber): ?UserAccount
    {
        $idType   = strtoupper(trim($idType)) === 'E' ? 'E' : 'V';
        $idNumber = Sanitizer::cedula($idNumber);
        if (!$idNumber) return null;

        return UserAccount::query()
            ->join('profile', 'profile.id', '=', 'user_account.profile_id')
            ->where('profile.id_type', $idType)
            ->where('profile.id_number', $idNumber)
            ->select('user_account.*')
            ->first();
    }

    /* ============================================================
     * CREACIÓN / ACTUALIZACIÓN
     * ============================================================ */

    public function create(array $data): UserAccount
    {
        return UserAccount::create($data);
    }

    public function updateStatus(int $id, string $status): bool
    {
        return (bool) UserAccount::where('id', $id)->update(['status' => $status]);
    }

    public function updatePassword(int $id, string $passwordHash): bool
    {
        return (bool) UserAccount::where('id', $id)->update(['password_hash' => $passwordHash]);
    }

    /* ============================================================
     * SECURITY TOKEN
     * ============================================================ */

    public function updateSecurityToken(int $id, string $tokenHash, string $tokenPrefix): bool
    {
        return (bool) UserAccount::where('id', $id)->update([
            'security_token_hash'       => $tokenHash,
            'security_token_prefix'     => $tokenPrefix,
            'security_token_rotated_at' => now(),
            'security_token_revoked_at' => null,
        ]);
    }

    public function revokeSecurityToken(int $id): bool
    {
        return (bool) UserAccount::where('id', $id)->update([
            'security_token_revoked_at' => now(),
        ]);
    }

    public function findBySecurityTokenHash(string $tokenHash): ?UserAccount
    {
        return UserAccount::where('security_token_hash', $tokenHash)
            ->whereNull('security_token_revoked_at')
            ->first();
    }

    /* ============================================================
     * CONSULTAS DEL ESTUDIANTE
     * ============================================================ */

    public function hasActiveStudentRole(int $userId): bool
    {
        $user = $this->findById($userId);
        if (!$user || !$user->isActive()) {
            return false;
        }

        return $user->roles()
            ->wherePivot('is_active', 1)
            ->where('role_name', 'Student')
            ->exists();
    }

    public function findStudentWithProfileAndCareer(int $studentId): ?UserAccount
    {
        $user = $this->findById($studentId);
        if (!$user || !$user->isActive()) {
            return null;
        }

        $hasStudentRole = $user->roles()
            ->wherePivot('is_active', 1)
            ->where('role_name', 'Student')
            ->exists();

        if (!$hasStudentRole) {
            return null;
        }

        return $user->load([
            'profile.career',
            'roles' => fn ($q) => $q->wherePivot('is_active', 1)->where('role_name', 'Student'),
        ]);
    }

    public function studentOwnsSession(int $studentId, int $sessionId): bool
    {
        $session = ClassSession::find($sessionId);
        if (!$session) {
            return false;
        }

        return SectionEnrollment::where('student_id', $studentId)
            ->where('section_id', $session->section_id)
            ->whereNotIn('status', ['Withdrawn', 'Rejected'])
            ->exists();
    }

    public function sessionCountsBySections(array $sectionIds): array
    {
        if ($sectionIds === []) {
            return [];
        }

        return ClassSession::whereIn('section_id', $sectionIds)
            ->selectRaw('section_id, COUNT(*) as total_sessions')
            ->groupBy('section_id')
            ->pluck('total_sessions', 'section_id')
            ->all();
    }

    public function attendedCountsByStudentAndSections(int $studentId, array $sectionIds): array
    {
        if ($sectionIds === []) {
            return [];
        }

        return Attendance::query()
            ->join('class_session', 'class_session.id', '=', 'attendance.session_id')
            ->where('attendance.student_id', $studentId)
            ->whereIn('class_session.section_id', $sectionIds)
            ->whereIn('attendance.attendance_status', ['Present', 'Late', 'Excused'])
            ->selectRaw('class_session.section_id, COUNT(*) as attended_sessions')
            ->groupBy('class_session.section_id')
            ->pluck('attended_sessions', 'class_session.section_id')
            ->all();
    }

    public function documentsByUser(int $userId, int $limit = 10): Collection
    {
        return DB::table('document_registration')
            ->where('user_id', $userId)
            ->orderByDesc('uploaded_at')
            ->limit($limit)
            ->select(['id', 'file_name', 'file_type', 'status', 'observations', 'uploaded_at'])
            ->get();
    }

    public function createDocument(array $data): int
    {
        return (int) DB::table('document_registration')->insertGetId($data);
    }

    /* ============================================================
     * CONSULTAS DEL DIRECTOR
     * ============================================================ */

    public function findWithProfile(int $userId): ?UserAccount
    {
        return UserAccount::with('profile')->find($userId);
    }

    public function activeCoordinatorsWithProfile(): Collection
    {
        return UserAccount::query()
            ->join('user_role', 'user_role.user_id', '=', 'user_account.id')
            ->join('system_role', 'system_role.id', '=', 'user_role.role_id')
            ->leftJoin('profile', 'profile.id', '=', 'user_account.profile_id')
            ->where('user_account.status', 'Approved')
            ->where('user_role.is_active', 1)
            ->where('system_role.role_name', 'Academic Coordinator')
            ->select(
                'user_account.id',
                'user_account.username',
                'profile.first_name',
                'profile.last_name',
                'profile.id_number'
            )
            ->orderBy('profile.last_name')
            ->get();
    }

    public function isActiveCoordinator(int $userId): bool
    {
        return DB::table('user_role')
            ->join('system_role', 'system_role.id', '=', 'user_role.role_id')
            ->where('user_role.user_id', $userId)
            ->where('user_role.is_active', 1)
            ->where('system_role.role_name', 'Academic Coordinator')
            ->exists();
    }

    /**
     * Personal activo operativo:
     * SOLO docentes y coordinadores aprobados con rol activo.
     * Excluye Student, Director y Super Administrator.
     */
    public function countActiveStaff(): int
    {
        return UserAccount::query()
            ->join('user_role', 'user_role.user_id', '=', 'user_account.id')
            ->join('system_role', 'system_role.id', '=', 'user_role.role_id')
            ->where('user_account.status', 'Approved')
            ->where('user_role.is_active', 1)
            ->whereIn('system_role.role_name', [
                'Teacher',
                'Academic Coordinator',
            ])
            ->distinct('user_account.id')
            ->count('user_account.id');
    }

    public function findByQrToken(string $qrToken): ?object
{
    if (!Schema::hasTable('user_account') || !Schema::hasColumn('user_account', 'qr_token')) {
        return null;
    }

    return DB::table('user_account')
        ->where('qr_token', $qrToken)
        ->first();
}

public function findByCredentialNumber(string $credentialNumber): ?object
{
    if (!Schema::hasTable('user_role') || !Schema::hasColumn('user_role', 'credential_number')) {
        return null;
    }

    $pivot = DB::table('user_role')
        ->where('credential_number', $credentialNumber)
        ->first();

    if (!$pivot) {
        return null;
    }

    return DB::table('user_account')
        ->where('id', $pivot->user_id)
        ->first();
}
    /* ============ COORDINATOR ============ */

    public function teachersByCareer(int $careerId): Collection
    {
        if (!Schema::hasTable('user_account') || !Schema::hasTable('user_role') || !Schema::hasTable('system_role')) {
            return collect();
        }

        $selectCols = [
            'ua.id', 'ua.username', 'ua.email', 'ua.status', 'ur.is_active',
            'p.first_name', 'p.last_name', 'p.id_number',
        ];

        $query = DB::table('user_account as ua')
            ->join('user_role as ur', 'ua.id', '=', 'ur.user_id')
            ->join('system_role as sr', 'ur.role_id', '=', 'sr.id')
            ->leftJoin('profile as p', 'ua.profile_id', '=', 'p.id')
            ->whereIn('sr.role_name', ['Teacher', 'Professor', 'Docente']);

        if (Schema::hasColumn('profile', 'career_id')) {
            $query->where(function ($q) use ($careerId) {
                $q->where('p.career_id', $careerId)->orWhereNull('p.career_id');
            });
        }

        return $query->select($selectCols)->get()->unique('id')->values();
    }

    public function teachersFromOtherCareers(int $careerId): Collection
    {
        if (!Schema::hasTable('user_account') || !Schema::hasTable('user_role') || !Schema::hasTable('system_role')) {
            return collect();
        }

        return DB::table('user_account as ua')
            ->join('user_role as ur', 'ua.id', '=', 'ur.user_id')
            ->join('system_role as sr', 'ur.role_id', '=', 'sr.id')
            ->leftJoin('profile as p', 'ua.profile_id', '=', 'p.id')
            ->whereIn('sr.role_name', ['Teacher', 'Professor', 'Docente'])
            ->whereNotNull('p.career_id')
            ->where('p.career_id', '!=', $careerId)
            ->select([
                'ua.id', 'ua.username', 'ua.email', 'ua.status', 'ur.is_active',
                'p.first_name', 'p.last_name', 'p.id_number', 'p.career_id',
            ])
            ->get()
            ->unique('id')
            ->values();
    }

    public function coordinatorsWithProfile(): Collection
    {
        $selectCols = [
            'u.id', 'u.email', 'u.status',
            'p.id_type', 'p.id_number', 'p.first_name', 'p.middle_name', 'p.last_name', 'p.second_last_name', 'p.career_id',
        ];

        return DB::table('user_account as u')
            ->leftJoin('profile as p', 'p.id', '=', 'u.profile_id')
            ->join('user_role as ur', 'ur.user_id', '=', 'u.id')
            ->join('system_role as sr', 'sr.id', '=', 'ur.role_id')
            ->where('ur.is_active', 1)
            ->whereRaw('LOWER(sr.role_name) LIKE ?', ['%coord%'])
            ->select($selectCols)
            ->distinct()
            ->get();
    }

    public function directorsWithProfile(): Collection
    {
        $selectCols = [
            'u.id', 'u.email', 'u.status',
            'p.id_type', 'p.id_number', 'p.first_name', 'p.middle_name', 'p.last_name', 'p.second_last_name', 'p.career_id',
        ];

        return DB::table('user_account as u')
            ->leftJoin('profile as p', 'p.id', '=', 'u.profile_id')
            ->join('user_role as ur', 'ur.user_id', '=', 'u.id')
            ->join('system_role as sr', 'sr.id', '=', 'ur.role_id')
            ->where('ur.is_active', 1)
            ->where(function ($q) {
                $q->whereRaw('LOWER(sr.role_name) LIKE ?', ['%direct%'])
                  ->orWhereRaw('LOWER(sr.role_name) LIKE ?', ['%super%']);
            })
            ->select($selectCols)
            ->distinct()
            ->get();
    }

    public function studentsByCareer(int $careerId): Collection
    {
        return DB::table('user_account as u')
            ->leftJoin('profile as p', 'p.id', '=', 'u.profile_id')
            ->join('user_role as ur', 'ur.user_id', '=', 'u.id')
            ->join('system_role as sr', 'sr.id', '=', 'ur.role_id')
            ->where('ur.is_active', 1)
            ->whereRaw('LOWER(sr.role_name) LIKE ?', ['%student%'])
            ->where('p.career_id', $careerId)
            ->select([
                'u.id', 'u.email', 'u.status',
                'p.id_type', 'p.id_number', 'p.first_name', 'p.middle_name', 'p.last_name', 'p.second_last_name', 'p.career_id',
            ])
            ->distinct()
            ->get();
    }

    public function findWithProfileById(int $userId): ?object
    {
        return DB::table('user_account as ua')
            ->leftJoin('profile as p', 'p.id', '=', 'ua.profile_id')
            ->where('ua.id', $userId)
            ->select('ua.*', 'p.id_number', 'p.first_name', 'p.last_name', 'p.id_type')
            ->first();
    }

    public function upsertTeacherRole(int $userId, string $credentialNumber): void
    {
        $role = $this->findRoleByName(['Teacher', 'Professor', 'Docente']);
        if (!$role) {
            throw new \RuntimeException('No se encontró el rol de Profesor en el sistema.');
        }

        $existing = DB::table('user_role')
            ->where('user_id', $userId)
            ->where('role_id', $role->id)
            ->first();

        if ($existing) {
            $update = ['is_active' => 1];
            if (Schema::hasColumn('user_role', 'credential_number') && empty($existing->credential_number)) {
                $update['credential_number'] = $credentialNumber;
            }
            DB::table('user_role')->where('id', $existing->id)->update($update);
            return;
        }

        $payload = ['user_id' => $userId, 'role_id' => $role->id];
        if (Schema::hasColumn('user_role', 'is_active')) $payload['is_active'] = 1;
        if (Schema::hasColumn('user_role', 'credential_number')) $payload['credential_number'] = $credentialNumber;
        if (Schema::hasColumn('user_role', 'credential_issued_at')) $payload['credential_issued_at'] = now();

        DB::table('user_role')->insert($payload);
    }

    public function updateStatusAndRoles(int $userId, string $status, bool $isActive): void
    {
        DB::table('user_account')->where('id', $userId)->update(['status' => $status]);

        if (Schema::hasTable('user_role')) {
            DB::table('user_role')
                ->where('user_id', $userId)
                ->update(['is_active' => $isActive ? 1 : 0]);
        }
    }

    public function assignCareerIfNull(int $profileId, int $careerId): void
    {
        if (!Schema::hasTable('profile') || !Schema::hasColumn('profile', 'career_id')) {
            return;
        }

        DB::table('profile')
            ->where('id', $profileId)
            ->whereNull('career_id')
            ->update(['career_id' => $careerId]);
    }

    public function usernameExists(string $username): bool
    {
        return DB::table('user_account')->where('username', $username)->exists();
    }

    public function isActiveTeacher(int $userId): bool
    {
        return DB::table('user_role as ur')
            ->join('system_role as sr', 'sr.id', '=', 'ur.role_id')
            ->where('ur.user_id', $userId)
            ->where('ur.is_active', 1)
            ->whereIn('sr.role_name', ['Teacher', 'Professor', 'Docente'])
            ->exists();
    }

    public function findRoleByName(array $names): ?object
    {
        return DB::table('system_role')->whereIn('role_name', $names)->first();
    }
}