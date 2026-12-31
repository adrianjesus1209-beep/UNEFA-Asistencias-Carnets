<?php

namespace App\DAO;

use App\DAO\Contracts\SectionEnrollmentDAOInterface;
use App\Models\SectionEnrollment;
use App\Support\Sanitizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SectionEnrollmentDAO implements SectionEnrollmentDAOInterface
{
    public function activeEnrollmentsForStudent(int $studentId): Collection
    {
        return SectionEnrollment::with(['section.subject', 'section.teacher.profile'])
            ->where('student_id', $studentId)
            ->whereIn('status', ['Enrolled', 'Approved'])
            ->get();
    }

    public function enrolledSectionsWithSubjects(int $studentId, int $periodId): Collection
    {
        return SectionEnrollment::with(['section.subject', 'section.teacher.profile'])
            ->where('student_id', $studentId)
            ->where('period_id', $periodId)
            ->whereIn('status', ['Enrolled', 'Approved'])
            ->get();
    }

    // solicitudes pendientes que el coordinador debe validar //
    public function pendingEnrollmentsByCareer(int $careerId): Collection
    {
        return SectionEnrollment::query()
            ->join('section', 'section.id', '=', 'section_enrollment.section_id')
            ->join('subject', 'subject.id', '=', 'section.subject_id')
            ->where('subject.career_id', $careerId)
            ->where('section_enrollment.status', 'Pending')
            ->select('section_enrollment.*')
            ->with(['student.profile', 'section.subject'])
            ->get();
    }

    public function validateEnrollment(int $enrollmentId, int $coordinatorId): bool
    {
        return (bool) SectionEnrollment::where('id', $enrollmentId)->update([
            'status'                   => 'Enrolled',
            'validated_by_coordinator' => 1,
        ]);
    }

    public function rejectEnrollment(int $enrollmentId, string $reason): bool
    {
        $reason = Sanitizer::clean($reason);

        return (bool) SectionEnrollment::where('id', $enrollmentId)->update([
            'status' => 'Rejected',
        ]);
    }

    public function globalEnrollmentCount(int $periodId): int
    {
        return SectionEnrollment::where('period_id', $periodId)
            ->whereIn('status', ['Enrolled', 'Approved'])
            ->count();
    }

    public function studentsBySection(int $sectionId): Collection
    {
        return SectionEnrollment::with('student.profile')
            ->where('section_id', $sectionId)
            ->whereIn('status', ['Enrolled', 'Approved'])
            ->get();
    }

    public function createEnrollment(array $data): SectionEnrollment
    {
        $now = now();

        return SectionEnrollment::create([
            'student_id'               => (int) $data['student_id'],
            'section_id'               => (int) $data['section_id'],
            'period_id'                => (int) $data['period_id'],
            'status'                   => (string) ($data['status'] ?? 'Enrolled'),
            'is_dragged'               => (bool) ($data['is_dragged'] ?? false),
            'final_grade'              => (int) ($data['final_grade'] ?? 0),
            'validated_by_coordinator' => (bool) ($data['validated_by_coordinator'] ?? false),
            'is_cycle_closed'          => (bool) ($data['is_cycle_closed'] ?? false),
            'assigned_at'              => $data['assigned_at'] ?? $now,
            'updated_at'               => $data['updated_at'] ?? $now,
        ]);
    }

        public function deleteBySection(int $sectionId): void {
        if (!Schema::hasTable('section_enrollment')) {
            return;
        }
        DB::table('section_enrollment')->where('section_id', $sectionId)->delete();
    }

    public function countEnrolledBySections(array $sectionIds, int $periodId): int {
        if (empty($sectionIds)) {
            return 0;
        }
        return DB::table('section_enrollment')
            ->whereIn('section_id', $sectionIds)
            ->where('period_id', $periodId)
            ->whereIn('status', ['Enrolled', 'Approved'])
            ->count();
    }

  public function inactivateByPeriodAndSections(int $periodId, array $sectionIds): int
{
    if (!Schema::hasTable('section_enrollment') || !Schema::hasColumn('section_enrollment', 'status')) {
        return 0;
    }

    $update = ['status' => 'Withdrawn'];
    if (Schema::hasColumn('section_enrollment', 'updated_at')) {
        $update['updated_at'] = now();
    }

    $query = DB::table('section_enrollment')->where(function ($q) use ($periodId, $sectionIds) {
        $q->where('period_id', $periodId);
        if (!empty($sectionIds)) {
            $q->orWhereIn('section_id', $sectionIds);
        }
    });

    return $query->update($update);
}
}