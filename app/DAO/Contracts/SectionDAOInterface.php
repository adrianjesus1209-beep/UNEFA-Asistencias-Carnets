<?php

namespace App\DAO\Contracts;

use App\Models\Section;
use Illuminate\Support\Collection;

interface SectionDAOInterface {
    public function findById(int $id): ?Section;
    public function findWithSubjectAndPeriod(int $sectionId): ?Section;
    public function activeSectionsByTeacher(int $teacherId, int $periodId): Collection;
    public function sectionsByCareer(int $careerId, int $periodId): Collection;
    public function activeSectionsCountByCareer(int $careerId, int $periodId): int;
    public function createSection(array $data): Section;
    public function updateSection(int $id, array $data): bool;

    // --- Coordinator ---
    public function findInCareers(int $sectionId, array $careerIds): ?object;
    public function existsActiveByNameAndSubject(int $periodId, string $sectionName, int $subjectId): bool;
    public function updateTeacher(int $sectionId, ?int $teacherId): bool;
    public function clearScheduleFields(int $sectionId): bool;
    public function deleteById(int $sectionId): bool;
    public function sectionsWithDetailsByPeriod(int $periodId, array $careerIds = []): Collection;
    public function createReturningId(array $data): int;
    public function updateById(int $sectionId, array $data): bool;
    public function countClosedSessions(int $sectionId, int $periodId): int;
}