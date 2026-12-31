<?php

namespace App\DAO;

use App\DAO\Contracts\SectionDAOInterface;
use App\Models\Section;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB; 
use Illuminate\Support\Facades\Schema;

class SectionDAO implements SectionDAOInterface {
    public function findById(int $id): ?Section {
        return Section::find($id);
    }

    public function findWithSubjectAndPeriod(int $sectionId): ?Section {
        return Section::with(['subject', 'period', 'teacher.profile'])
            ->find($sectionId);
    }

    // secciones activas del profesor  //
    public function activeSectionsByTeacher(int $teacherId, int $periodId): Collection {
        return Section::with(['subject', 'period'])
            ->where('teacher_id', $teacherId)
            ->where('period_id', $periodId)
            ->where('status', 'Active')
            ->get();
    }

    // secciones de una carrera en el periodo //
    public function sectionsByCareer(int $careerId, int $periodId): Collection {
        return Section::query()
            ->join('subject', 'subject.id', '=', 'section.subject_id')
            ->where('subject.career_id', $careerId)
            ->where('section.period_id', $periodId)
            ->select('section.*')
            ->with(['subject', 'teacher.profile'])
            ->get();
    }

    public function activeSectionsCountByCareer(int $careerId, int $periodId): int {
        return Section::query()
            ->join('subject', 'subject.id', '=', 'section.subject_id')
            ->where('subject.career_id', $careerId)
            ->where('section.period_id', $periodId)
            ->where('section.status', 'Active')
            ->count();
    }

    public function createSection(array $data): Section {
        return Section::create($data);
    }

    public function updateSection(int $id, array $data): bool {
        return (bool) Section::where('id', $id)->update($data);
    }    /* ============ COORDINATOR ============ */

    public function findInCareers(int $sectionId, array $careerIds): ?object {
        if (!Schema::hasTable('section') || !Schema::hasTable('subject')) {
            return null;
        }

        return DB::table('section as sec')
            ->join('subject as sub', 'sec.subject_id', '=', 'sub.id')
            ->where('sec.id', $sectionId)
            ->whereIn('sub.career_id', $careerIds)
            ->select(['sec.*', 'sub.career_id', 'sub.semester', 'sub.subject_name'])
            ->first();
    }

    public function existsActiveByNameAndSubject(int $periodId, string $sectionName, int $subjectId): bool {
        return DB::table('section')
            ->where('period_id', $periodId)
            ->where('section_name', $sectionName)
            ->where('subject_id', $subjectId)
            ->where('status', 'Active')
            ->exists();
    }

    public function updateTeacher(int $sectionId, ?int $teacherId): bool {
        return DB::table('section')
            ->where('id', $sectionId)
            ->update(['teacher_id' => $teacherId]) > 0;
    }

    public function clearScheduleFields(int $sectionId): bool {
        $update = [];
        foreach (['day_of_week', 'start_time', 'end_time'] as $col) {
            if (Schema::hasColumn('section', $col)) {
                $update[$col] = null;
            }
        }
        if (empty($update)) {
            return false;
        }
        return DB::table('section')->where('id', $sectionId)->update($update) > 0;
    }

    public function deleteById(int $sectionId): bool {
        return DB::table('section')->where('id', $sectionId)->delete() > 0;
    }

    public function sectionsWithDetailsByPeriod(int $periodId, array $careerIds = []): Collection {
        $query = DB::table('section as sec')
            ->leftJoin('subject as sub', 'sec.subject_id', '=', 'sub.id')
            ->leftJoin('user_account as ua', 'sec.teacher_id', '=', 'ua.id')
            ->leftJoin('profile as p', 'ua.profile_id', '=', 'p.id')
            ->where('sec.period_id', $periodId)
            ->where('sec.status', 'Active');

        if (!empty($careerIds)) {
            $query->whereIn('sub.career_id', $careerIds);
        }

        return $query->select([
                'sec.id',
                'sec.subject_id',
                'sec.teacher_id',
                'sec.section_name',
                'sec.day_of_week',
                'sec.start_time',
                'sec.end_time',
                'sec.classroom',
                'sub.subject_name',
                'sub.semester',
                'sub.career_id as subject_career_id',
                'p.first_name',
                'p.last_name',
                'ua.username',
            ])
            ->get();
    }

    public function createReturningId(array $data): int {
        return (int) DB::table('section')->insertGetId($data);
    }

    public function updateById(int $sectionId, array $data): bool {
        return DB::table('section')->where('id', $sectionId)->update($data) > 0;
    }

    public function countClosedSessions(int $sectionId, int $periodId): int
{
    if (!Schema::hasTable('class_session')) {
        return 0;
    }

    return DB::table('class_session')
        ->where('section_id', $sectionId)
        ->where('period_id', $periodId)
        ->where('status', 'Closed')
        ->count();
}

public function inactivateByPeriodAndCareer(int $periodId, int $careerId): int
{
    if (!Schema::hasColumn('section', 'status')) {
        return 0;
    }

    $sectionIds = DB::table('section as sec')
        ->leftJoin('subject as sub', 'sec.subject_id', '=', 'sub.id')
        ->where('sec.period_id', $periodId)
        ->where(function ($q) use ($careerId) {
            $q->where('sub.career_id', $careerId)->orWhereNull('sub.career_id');
        })
        ->pluck('sec.id')
        ->map(fn ($id) => (int) $id)
        ->all();

    if (empty($sectionIds)) {
        return 0;
    }

    $update = ['status' => 'Inactive'];
    if (Schema::hasColumn('section', 'updated_at')) {
        $update['updated_at'] = now();
    }

    return DB::table('section')->whereIn('id', $sectionIds)->update($update);
}

}