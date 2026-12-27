<?php

namespace App\Contracts\Daos;

interface CarnetScanDaoInterface
{
    public function findAccountByUniqueCode(string $code): ?object;

    public function hasActiveRole(int $userId, string $roleName): bool;

    public function getActiveAcademicPeriod(): ?object;

    public function teacherHasAssignedSubjectInPeriod(int $teacherId, int $periodId): bool;

    public function getSessionWithSectionInfo(int $sessionId): ?object;

    public function isStudentEnrolledInSectionAndPeriod(
        int $studentId,
        int $sectionId,
        int $subjectId,
        int $periodId
    ): bool;

    public function markPresentInSession(int $sessionId, int $targetUserId, int $registeredById): void;
}