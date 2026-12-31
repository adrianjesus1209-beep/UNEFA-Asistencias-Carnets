<?php

namespace App\DAO\Contracts;

use App\Models\UserAccount;
use Illuminate\Support\Collection;

interface UserAccountDAOInterface
{
    // --- Búsquedas base ---
    public function findById(int $id): ?UserAccount;
    public function findByUsername(string $username): ?UserAccount;
    public function findByEmail(string $email): ?UserAccount;
    public function findByIdNumber(string $idType, string $idNumber): ?UserAccount;

    // --- Búsquedas para carnet/QR ---
    public function findByQrToken(string $qrToken): ?object;
    public function findByCredentialNumber(string $credentialNumber): ?object;

    // --- Creación / actualización ---
    public function create(array $data): UserAccount;
    public function updateStatus(int $id, string $status): bool;
    public function updatePassword(int $id, string $passwordHash): bool;

    // --- Security token ---
    public function updateSecurityToken(int $id, string $tokenHash, string $tokenPrefix): bool;
    public function revokeSecurityToken(int $id): bool;
    public function findBySecurityTokenHash(string $tokenHash): ?UserAccount;

    // --- Consultas del estudiante ---
    public function hasActiveStudentRole(int $userId): bool;
    public function findStudentWithProfileAndCareer(int $studentId): ?UserAccount;
    public function studentOwnsSession(int $studentId, int $sessionId): bool;
    public function sessionCountsBySections(array $sectionIds): array;
    public function attendedCountsByStudentAndSections(int $studentId, array $sectionIds): array;
    public function documentsByUser(int $userId, int $limit = 10): Collection;
    public function createDocument(array $data): int;

    // --- Consultas del director ---
    public function findWithProfile(int $userId): ?UserAccount;
    public function activeCoordinatorsWithProfile(): Collection;
    public function isActiveCoordinator(int $userId): bool;
    public function countActiveStaff(): int;

        // --- Coordinator ---
    public function teachersByCareer(int $careerId): Collection;
    public function teachersFromOtherCareers(int $careerId): Collection;
    public function coordinatorsWithProfile(): Collection;
    public function directorsWithProfile(): Collection;
    public function studentsByCareer(int $careerId): Collection;
    public function findWithProfileById(int $userId): ?object;
    public function upsertTeacherRole(int $userId, string $credentialNumber): void;
    public function updateStatusAndRoles(int $userId, string $status, bool $isActive): void;
    public function assignCareerIfNull(int $profileId, int $careerId): void;
    public function usernameExists(string $username): bool;
    public function isActiveTeacher(int $userId): bool;
    public function findRoleByName(array $names): ?object;
}