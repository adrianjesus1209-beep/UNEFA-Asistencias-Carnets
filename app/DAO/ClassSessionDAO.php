<?php

namespace App\DAO;

use App\DAO\Contracts\ClassSessionDAOInterface;
use App\Models\ClassSession;
use App\Support\Sanitizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB; 
use Illuminate\Support\Facades\Schema;

class ClassSessionDAO implements ClassSessionDAOInterface {
    public function findById(int $id): ?ClassSession {
        return ClassSession::find($id);
    }

    public function findOpenBySection(int $sectionId): ?ClassSession {
        return ClassSession::where('section_id', $sectionId)
            ->where('status', 'Open')
            ->first();
    }

    public function sessionsBySection(int $sectionId, int $limit = 20): Collection {
        return ClassSession::where('section_id', $sectionId)
            ->orderByDesc('session_date')
            ->limit($limit)
            ->get();
    }

    public function openSession(int $sectionId, int $periodId, int $openedById, array $data): ClassSession {
        return ClassSession::create([
            'section_id'        => $sectionId,
            'period_id'         => $periodId,
            'opened_by_id'      => $openedById,
            'session_date'      => $data['session_date'] ?? now()->toDateString(),
            'start_time'        => $data['start_time'] ?? now()->toTimeString(),
            'tolerance_minutes' => $data['tolerance_minutes'] ?? 15,
            'session_type'      => $data['session_type'] ?? 'Regular',
            'week_number'       => $data['week_number'] ?? null,
            'status'            => 'Open',
            'observations'      => isset($data['observations'])
                ? Sanitizer::clean($data['observations'])
                : null,
        ]);
    }

    public function closeSession(int $sessionId): bool {
        return (bool) ClassSession::where('id', $sessionId)->update([
            'status'   => 'Closed',
            'end_time' => now()->toTimeString(),
        ]);
    }

    public function countSessionsByTeacher(int $teacherId, int $periodId): int {
        return ClassSession::query()
            ->join('section', 'section.id', '=', 'class_session.section_id')
            ->where('section.teacher_id', $teacherId)
            ->where('class_session.period_id', $periodId)
            ->where('class_session.status', 'Closed')
            ->count();
    }

        public function findTodayBySectionAndPeriod(int $sectionId, int $periodId): ?object {
        if (!Schema::hasTable('class_session')) {
            return null;
        }
        return DB::table('class_session')
            ->where('section_id', $sectionId)
            ->where('period_id', $periodId)
            ->where('session_date', now()->toDateString())
            ->orderByDesc('id')
            ->first();
    }

    public function createSession(array $payload): int {
        if (!Schema::hasTable('class_session')) {
            return 0;
        }
        return (int) DB::table('class_session')->insertGetId($payload);
    }

    public function deleteBySection(int $sectionId): void {
        if (!Schema::hasTable('class_session')) {
            return;
        }
        DB::table('class_session')->where('section_id', $sectionId)->delete();
    }

    public function closeByPeriodAndSections(int $periodId, array $sectionIds): int {
        if (!Schema::hasTable('class_session') || !Schema::hasColumn('class_session', 'status')) {
            return 0;
        }

        $update = ['status' => 'Closed'];
        if (Schema::hasColumn('class_session', 'qr_expires_at')) {
            $update['qr_expires_at'] = now();
        }
        if (Schema::hasColumn('class_session', 'updated_at')) {
            $update['updated_at'] = now();
        }

        $query = DB::table('class_session')->where(function ($q) use ($periodId, $sectionIds) {
            $q->where('period_id', $periodId);
            if (!empty($sectionIds)) {
                $q->orWhereIn('section_id', $sectionIds);
            }
        });

        return $query->update($update);
    }
}