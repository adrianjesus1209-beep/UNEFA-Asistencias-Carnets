<?php

namespace App\DAO;

use App\DAO\Contracts\SubjectDAOInterface;
use App\Models\Subject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SubjectDAO implements SubjectDAOInterface {
    public function findById(int $id): ?Subject {
        return Subject::find($id);
    }
 
    public function byCareer(int $careerId): Collection {
        return Subject::where('career_id', $careerId)
            ->orderBy('semester')
            ->orderBy('display_order')
            ->get();
    }

    public function findByCareerAndSemester(int $careerId, int $semester): Collection {
        return Subject::where('career_id', $careerId)
            ->where('semester', $semester)
            ->orderBy('display_order')
            ->get();
    }

    public function allWithCareer(): Collection {
        return Subject::with('career')->get();
    }

        public function codeExists(string $code): bool {
        return DB::table('subject')->where('subject_code', $code)->exists();
    }

    public function nextDisplayOrder(int $careerId, int $semester): int {
        $max = (int) DB::table('subject')
            ->where('career_id', $careerId)
            ->where('semester', $semester)
            ->max('display_order');

        return max(1, $max + 1);
    }

    public function create(array $data): int {
        return (int) DB::table('subject')->insertGetId($data);
    }

    public function orderedByCareer(int $careerId): Collection {
        return DB::table('subject')
            ->where('career_id', $careerId)
            ->orderBy('semester')
            ->orderBy('display_order')
            ->orderBy('subject_name')
            ->get();
    }
}