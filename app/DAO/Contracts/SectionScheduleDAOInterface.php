<?php

namespace App\DAO\Contracts;

use Illuminate\Support\Collection;

interface SectionScheduleDAOInterface
{
    public function slotsBySection(int $sectionId): Collection;
    public function replaceSlots(int $sectionId, array $slots): void;
    public function deleteBySection(int $sectionId): void;
    public function updateClassroomBySection(int $sectionId, string $classroom): void;
}