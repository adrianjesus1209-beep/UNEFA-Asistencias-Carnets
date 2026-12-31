<?php

use App\DAO\Contracts\AcademicPeriodDAOInterface;
use App\DAO\Contracts\AttendanceDAOInterface;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('attendance:close-daily', function (
    AcademicPeriodDAOInterface $academicPeriodDAO,
    AttendanceDAOInterface $attendanceDAO
) {
    $periods = $academicPeriodDAO->all();
    $totalProcessed = 0;

    foreach ($periods as $period) {
        $totalProcessed += $attendanceDAO->closeExpiredSessionsAndMarkAbsences((int) $period->id);
    }

    $this->info("Sesiones cerradas e inasistencias procesadas: {$totalProcessed}");
})->purpose('Cierra sesiones vencidas y marca como Absent a quienes no fueron marcados como asistentes');

Schedule::command('attendance:close-daily')->dailyAt('00:05');