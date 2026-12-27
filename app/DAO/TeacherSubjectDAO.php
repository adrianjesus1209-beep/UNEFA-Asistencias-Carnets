<?php

namespace App\DAO;

use App\DAO\Contracts\TeacherSubjectDAOInterface;
use App\Models\TeacherSubject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB; 
use Illuminate\Support\Facades\Schema;

class TeacherSubjectDAO implements TeacherSubjectDAOInterface {
    public function subjectsByTeacher(int $teacherId): Collection {
        return TeacherSubject::with('subject')
            ->where('teacher_id', $teacherId)
            ->get();
    }

    // docentes adscritos a una carrera //
    public function teachersByCareer(int $careerId): Collection {
        return TeacherSubject::query()
            ->join('subject', 'subject.id', '=', 'teacher_subject.subject_id')
            ->where('subject.career_id', $careerId)
            ->select('teacher_subject.teacher_id')
            ->distinct()
            ->get();
    }

    public function assignTeacherToSubject(int $teacherId, int $subjectId, ?int $assignedById = null): bool {
        return (bool) TeacherSubject::updateOrCreate(
            ['teacher_id' => $teacherId, 'subject_id' => $subjectId],
            ['assigned_by_id' => $assignedById]
        );
    }

    public function removeTeacherFromSubject(int $teacherId, int $subjectId): bool {
        return (bool) TeacherSubject::where('teacher_id', $teacherId)
            ->where('subject_id', $subjectId)
            ->delete();
    }

        public function exists(int $teacherId, int $subjectId): bool {
        if (!Schema::hasTable('teacher_subject')) {
            return false;
        }
        return DB::table('teacher_subject')
            ->where('teacher_id', $teacherId)
            ->where('subject_id', $subjectId)
            ->exists();
    }

    public function cleanupIfOrphan(int $teacherId, int $subjectId): void {
        if (
            $teacherId <= 0 || $subjectId <= 0 ||
            !Schema::hasTable('teacher_subject') || !Schema::hasTable('section')
        ) {
            return;
        }

        $stillHasSection = DB::table('section')
            ->where('teacher_id', $teacherId)
            ->where('subject_id', $subjectId)
            ->exists();

        if (!$stillHasSection) {
            DB::table('teacher_subject')
                ->where('teacher_id', $teacherId)
                ->where('subject_id', $subjectId)
                ->delete();
        }
    }
}