<?php

namespace App\DAO\Contracts;

use App\Models\Attendance;
use Illuminate\Support\Collection;

interface AttendanceDAOInterface
{
    public function registerAttendance(
        int $sessionId,
        int $studentId,
        string $status,
        string $method,
        ?int $registeredById = null
    ): Attendance;

    public function hasAttendance(int $sessionId, int $studentId): bool;

    public function attendanceBySession(int $sessionId): Collection;

    public function percentageByStudentAndSection(int $studentId, int $sectionId): float;

    public function historyByStudent(int $studentId, int $limit = 50): Collection;

    public function statisticsBySection(int $sectionId): array;

    public function globalStatisticsByPeriod(int $periodId): array;

    public function statisticsByFaculty(int $periodId): array;

    public function attendanceOfTeacherToday(int $teacherId, string $date): array;

    public function countQrAccessesByPeriod(int $periodId): int;

    public function historyByStudentAndSection(int $studentId, int $sectionId): Collection;

    public function byCareerAndPeriod(int $careerId, int $periodId): Collection;

    // --- Asistencia de profesores y cierre automático ---
    public function findTeacherByQrOrCredential(string $qrCode): ?object;

        // --- Asistencia real (cruce enrollment × sessions) ---
    public function careerAttendanceRate(int $careerId, int $periodId): float;
    public function sectionAttendanceRate(int $sectionId, int $periodId): float;

    public function markProfessorAttendance(
        int $teacherId,
        int $careerId,
        int $periodId,
        ?int $sectionId,
        string $status,
        string $method,
        ?int $registeredById = null,
        ?string $observation = null,
        ?int $sessionId = null
    ): array;

    public function closeExpiredSessionsAndMarkAbsences(int $periodId, ?string $beforeDate = null): int;
}