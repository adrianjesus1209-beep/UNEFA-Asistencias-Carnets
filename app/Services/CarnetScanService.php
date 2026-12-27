<?php

namespace App\Services;

use App\Contracts\Daos\CarnetScanDaoInterface;
use InvalidArgumentException;

class CarnetScanService
{
    public function __construct(private readonly CarnetScanDaoInterface $scanDao)
    {
    }

    public function scanTeacherByCoordinator(string $scannedCode, int $coordinatorId, int $sessionId): array
    {
        if (preg_match('#[?&]qr_token=([^&]+)#', $scannedCode, $m)) {
            $scannedCode = urldecode($m[1]);
        }

        $target = $this->scanDao->findAccountByUniqueCode($scannedCode);

        if (!$target) {
            throw new InvalidArgumentException('Código de carnet no válido.');
        }

        if (!$this->scanDao->hasActiveRole((int) $target->id, 'Teacher')) {
            throw new InvalidArgumentException('El código escaneado no pertenece a un profesor.');
        }

        $activePeriod = $this->scanDao->getActiveAcademicPeriod();
        if (!$activePeriod) {
            throw new InvalidArgumentException('No hay un ciclo escolar activo configurado.');
        }

        if (!$this->scanDao->teacherHasAssignedSubjectInPeriod((int) $target->id, (int) $activePeriod->id)) {
            throw new InvalidArgumentException('Este profesor no está activo en este ciclo escolar.');
        }

        $session = $this->scanDao->getSessionWithSectionInfo($sessionId);
        if (!$session || (int) $session->period_id !== (int) $activePeriod->id) {
            throw new InvalidArgumentException('La sesión no corresponde al ciclo escolar activo.');
        }

        $this->scanDao->markPresentInSession($sessionId, (int) $target->id, $coordinatorId);

        return [
            'status' => 'Present',
            'user_id' => (int) $target->id,
            'full_name' => trim("{$target->first_name} {$target->last_name}"),
            'id_number' => "{$target->id_type}-{$target->id_number}",
            'period_name' => $activePeriod->period_name,
        ];
    }

    public function scanStudentByTeacher(string $scannedCode, int $teacherId, int $sessionId): array
    {
        if (preg_match('#[?&]qr_token=([^&]+)#', $scannedCode, $m)) {
            $scannedCode = urldecode($m[1]);
        }

        $target = $this->scanDao->findAccountByUniqueCode($scannedCode);

        if (!$target || !$this->scanDao->hasActiveRole((int) $target->id, 'Student')) {
            throw new InvalidArgumentException('Escaneo no permitido.');
        }

        $activePeriod = $this->scanDao->getActiveAcademicPeriod();
        if (!$activePeriod) {
            throw new InvalidArgumentException('Escaneo no permitido.');
        }

        $session = $this->scanDao->getSessionWithSectionInfo($sessionId);
        if (
            !$session ||
            (int) $session->teacher_id !== $teacherId ||
            (int) $session->period_id !== (int) $activePeriod->id
        ) {
            throw new InvalidArgumentException('Escaneo no permitido.');
        }

        $isEnrolled = $this->scanDao->isStudentEnrolledInSectionAndPeriod(
            (int) $target->id,
            (int) $session->section_id,
            (int) $session->subject_id,
            (int) $activePeriod->id
        );

        if (!$isEnrolled) {
            throw new InvalidArgumentException('Escaneo no permitido.');
        }

        $this->scanDao->markPresentInSession($sessionId, (int) $target->id, $teacherId);

        return [
            'status' => 'Present',
            'student_id' => (int) $target->id,
            'full_name' => trim("{$target->first_name} {$target->last_name}"),
            'id_number' => "{$target->id_type}-{$target->id_number}",
        ];
    }
}