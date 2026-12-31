<?php

namespace App\DAO;

use App\DAO\Contracts\SectionScheduleDAOInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SectionScheduleDAO implements SectionScheduleDAOInterface
{
    public function slotsBySection(int $sectionId): Collection
    {
        if (!Schema::hasTable('section_schedule')) {
            return collect();
        }

        return DB::table('section_schedule')
            ->where('section_id', $sectionId)
            ->orderBy('start_time')
            ->get();
    }

    public function replaceSlots(int $sectionId, array $slots): void
    {
        if (!Schema::hasTable('section_schedule')) {
            return;
        }

        $hasClassroom = Schema::hasColumn('section_schedule', 'classroom');
        $hasCreated   = Schema::hasColumn('section_schedule', 'created_at');
        $hasUpdated   = Schema::hasColumn('section_schedule', 'updated_at');

        DB::table('section_schedule')->where('section_id', $sectionId)->delete();

        foreach ($slots as $slot) {
            $row = [
                'section_id'  => $sectionId,
                'day_of_week' => $slot['day_of_week'],
                'start_time'  => $slot['start_time'],
                'end_time'    => $slot['end_time'],
            ];
            if ($hasClassroom) $row['classroom']  = $slot['classroom'] ?? 'Aula 01';
            if ($hasCreated)   $row['created_at'] = now();
            if ($hasUpdated)   $row['updated_at'] = now();

            DB::table('section_schedule')->insert($row);
        }
    }

    public function deleteBySection(int $sectionId): void
    {
        if (!Schema::hasTable('section_schedule')) {
            return;
        }
        DB::table('section_schedule')->where('section_id', $sectionId)->delete();
    }

    public function updateClassroomBySection(int $sectionId, string $classroom): void
    {
        if (!Schema::hasTable('section_schedule') || !Schema::hasColumn('section_schedule', 'classroom')) {
            return;
        }
        DB::table('section_schedule')
            ->where('section_id', $sectionId)
            ->update(['classroom' => $classroom]);
    }
}