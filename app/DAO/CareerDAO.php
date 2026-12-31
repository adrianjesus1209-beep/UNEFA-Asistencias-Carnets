<?php

namespace App\DAO;

use App\DAO\Contracts\CareerDAOInterface;
use App\Models\Career;
use App\Support\Sanitizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CareerDAO implements CareerDAOInterface {
    public function findById(int $id): ?Career {
        return Career::find($id);
    }

    public function findByCode(string $code): ?Career {
        $code = Sanitizer::clean($code);
        if (!$code) return null;

        return Career::where('career_code', $code)->first();
    }

    public function all(): Collection {
        return Career::orderBy('career_name')->get();
    }

    // para el director: carreras con matricula real de estudiantes, secciones activas y coordinador //
    public function allWithStatistics(): Collection {
        return Career::query()
            ->leftJoin('profile', 'profile.career_id', '=', 'career.id')
            ->leftJoin('user_account', function ($join) {
                $join->on('user_account.profile_id', '=', 'profile.id')
                    ->where('user_account.status', '=', 'Approved');
            })
            ->leftJoin('user_role', function ($join) {
                $join->on('user_role.user_id', '=', 'user_account.id')
                    ->where('user_role.is_active', '=', 1);
            })
            ->leftJoin('system_role', function ($join) {
                $join->on('system_role.id', '=', 'user_role.role_id')
                    ->where('system_role.role_name', '=', 'Student');
            })
            ->leftJoin('subject', 'subject.career_id', '=', 'career.id')
            ->leftJoin('section', function ($join) {
                $join->on('section.subject_id', '=', 'subject.id')
                    ->where('section.status', '=', 'Active');
            })
            ->select(
                'career.*',
                DB::raw('COUNT(DISTINCT CASE WHEN system_role.id IS NOT NULL THEN user_account.id END) as student_count'),
                DB::raw('COUNT(DISTINCT section.id) as active_section_count')
            )
            ->groupBy('career.id', 'career.career_code', 'career.career_name', 'career.coordinator_id')
            ->orderBy('career.career_name')
            ->get();
    }

    public function coordinatorOf(int $careerId): ?int {
        return Career::where('id', $careerId)->value('coordinator_id');
    }

    public function assignCoordinator(int $careerId, int $coordinatorId): bool {
        $career = Career::find($careerId);
        if (!$career) {
            return false;
        }

        if ((int) $career->coordinator_id === $coordinatorId) {
            return true;
        }

        return Career::where('id', $careerId)
            ->update(['coordinator_id' => $coordinatorId]) > 0;
    }

    // metricas para la tarjeta del coordinador/director //
    public function statisticsByCareer(int $careerId): array {
        $studentCount = DB::table('profile')
            ->join('user_account', 'user_account.profile_id', '=', 'profile.id')
            ->join('user_role', 'user_role.user_id', '=', 'user_account.id')
            ->join('system_role', 'system_role.id', '=', 'user_role.role_id')
            ->where('profile.career_id', $careerId)
            ->where('user_account.status', 'Approved')
            ->where('user_role.is_active', 1)
            ->where('system_role.role_name', 'Student')
            ->distinct('user_account.id')
            ->count('user_account.id');

        $teacherCount = DB::table('teacher_subject')
            ->join('subject', 'subject.id', '=', 'teacher_subject.subject_id')
            ->join('user_account', 'user_account.id', '=', 'teacher_subject.teacher_id')
            ->join('user_role', 'user_role.user_id', '=', 'user_account.id')
            ->join('system_role', 'system_role.id', '=', 'user_role.role_id')
            ->where('subject.career_id', $careerId)
            ->where('user_account.status', 'Approved')
            ->where('user_role.is_active', 1)
            ->where('system_role.role_name', 'Teacher')
            ->distinct('teacher_subject.teacher_id')
            ->count('teacher_subject.teacher_id');

        $sectionCount = DB::table('section')
            ->join('subject', 'subject.id', '=', 'section.subject_id')
            ->where('subject.career_id', $careerId)
            ->where('section.status', 'Active')
            ->count();

        return [
            'students' => $studentCount,
            'teachers' => $teacherCount,
            'sections' => $sectionCount,
        ];
    }

    public function findIdByCodeOrName(string $codeOrName): ?int
    {
        $codeOrName = Sanitizer::clean($codeOrName);
        if (!$codeOrName) {
            return null;
        }

        return Career::query()
            ->where('career_code', $codeOrName)
            ->orWhere('career_name', $codeOrName)
            ->value('id');
    }

    public function firstId(): ?int
    {
        return Career::query()->value('id');
    }
}