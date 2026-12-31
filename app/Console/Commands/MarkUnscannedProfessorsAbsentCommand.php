<?php

namespace App\Console\Commands;

use App\DAO\Contracts\AcademicPeriodDAOInterface;
use App\DAO\Contracts\AttendanceDAOInterface;
use App\DAO\Contracts\AuditLogDAOInterface;
use Illuminate\Console\Command;

class MarkUnscannedProfessorsAbsentCommand extends Command
{
    protected $signature = 'attendance:mark-unscanned-professors-absent';
    protected $description = 'Marca automáticamente como inasistente a los profesores que no fueron escaneados ni marcados manualmente como asistente.';

    public function handle(
        AcademicPeriodDAOInterface $academicPeriodDAO,
        AttendanceDAOInterface $attendanceDAO,
        AuditLogDAOInterface $auditLogDAO,
    ): int {
        $activePeriod = $academicPeriodDAO->active();
        if (!$activePeriod) {
            $this->info('No hay período académico activo.');
            return self::SUCCESS;
        }

        $updatedCount = $attendanceDAO->markExpiredUnconfirmedProfessorsAbsent((int) $activePeriod->id);

        if ($updatedCount > 0) {
            $auditLogDAO->log(
                0,
                'attendance.auto_absent_professors',
                "Marcados {$updatedCount} registros de profesores como inasistente por falta de registro QR o manual.",
                '127.0.0.1'
            );
        }

        $this->info("Registros actualizados a inasistente: {$updatedCount}");
        return self::SUCCESS;
    }
}