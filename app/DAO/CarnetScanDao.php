<?php

namespace App\Daos;

use App\Contracts\Daos\CarnetScanDaoInterface;
use Illuminate\Support\Facades\DB;

class CarnetScanDao implements CarnetScanDaoInterface
{
    public function findAccountByUniqueCode(string $code): ?object
    {
        $cleanCode = trim($code);
        if ($cleanCode === '') {
            return null;
        }

        $account = DB::table('user_account as ua')
            ->join('profile as p', 'p.id', '=', 'ua.profile_id')
            ->select('ua.*', 'p.first_name', 'p.last_name', 'p.id_type', 'p.id_number')
            ->where('ua.qr_token', $cleanCode)
            ->first();

        if ($account) {
            return $account;
        }

        return DB::table('user_role as ur')
            ->join('user_account as ua', 'ua.id', '=', 'ur.user_id')
            ->join('profile as p', 'p.id', '=', 'ua.profile_id')
            ->select('ua.*', 'p.first_name', 'p.last_name', 'p.id_type', 'p.id_number')
            ->where('ur.credential_number', $cleanCode)
            ->first();
    }

    public function hasActiveRole(int $userId, string $roleName): bool
    {
        return DB::table('user_role as ur')
            ->join('system_role as sr', 'sr.id', '=', 'ur.role_id')
            ->where('ur.user_id', $userId)
            ->where('sr.role_name', $roleName)
            ->where('ur.is_active', 1)
            ->exists();
    }

    public function getActiveAcademicPeriod(): ?object
    {
        return DB::table('academic_period')
            ->where('status', 'Active')
            ->orderByDesc('id')
            ->first();
    }

    public function teacherHasAssignedSubjectInPeriod(int $teacherId, int $periodId): bool
    {
        return DB::table('section as s')
            ->join('teacher_subject as ts', function ($join) {
                $join->on('ts.teacher_id', '=', 's.teacher_id')
                    ->on('ts.subject_id', '=', 's.subject_id');
            })
            ->where('s.teacher_id', $teacherId)
            ->where('s.period_id', $periodId)
            ->where('s.status', 'Active')
            ->exists();
    }

    public function getSessionWithSectionInfo(int $sessionId): ?object
    {
        return DB::table('class_session as cs')
            ->join('section as s', 's.id', '=', 'cs.section_id')
            ->select('cs.*', 's.subject_id', 's.teacher_id')
            ->where('cs.id', $sessionId)
            ->first();
    }

    public function isStudentEnrolledInSectionAndPeriod(
        int $studentId,
        int $sectionId,
        int $subjectId,
        int $periodId
    ): bool {
        return DB::table('section_enrollment as se')
            ->join('section as s', 's.id', '=', 'se.section_id')
            ->where('se.student_id', $studentId)
            ->where('se.section_id', $sectionId)
            ->where('se.period_id', $periodId)
            ->where('s.subject_id', $subjectId)
            ->where('se.status', 'Enrolled')
            ->exists();
    }

    public function markPresentInSession(int $sessionId, int $targetUserId, int $registeredById): void
    {
        $existing = DB::table('attendance')
            ->where('session_id', $sessionId)
            ->where('student_id', $targetUserId)
            ->first();

        if ($existing) {
            DB::table('attendance')
                ->where('id', $existing->id)
                ->update([
                    'registered_by_id' => $registeredById,
                    'attendance_status' => 'Present',
                    'registration_method' => 'QR',
                    'recorded_at' => now(),
                ]);
        } else {
            DB::table('attendance')->insert([
                'session_id' => $sessionId,
                'student_id' => $targetUserId,
                'registered_by_id' => $registeredById,
                'attendance_status' => 'Present',
                'registration_method' => 'QR',
                'recorded_at' => now(),
            ]);
        }
    }
}