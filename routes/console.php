<?php

use App\DAO\Contracts\AcademicPeriodDAOInterface;
use App\DAO\Contracts\AttendanceDAOInterface;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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

// ── Monitoreo de fuerza bruta (OWASP A09) ───────────────────
Artisan::command('security:alert-bruteforce', function () {
    // 1) IPs con ≥ 10 intentos fallidos en los últimos 5 minutos
    $suspiciousIps = DB::table('failed_attempt')
        ->where('created_at', '>=', now()->subMinutes(5))
        ->groupBy('ip_address')
        ->havingRaw('COUNT(*) >= 10')
        ->select('ip_address', DB::raw('COUNT(*) as total'))
        ->get();

    foreach ($suspiciousIps as $row) {
        Log::warning('BRUTE_FORCE_IP_DETECTED', [
            'ip'       => $row->ip_address,
            'attempts' => $row->total,
            'window'   => '5min',
        ]);
    }

    // 2) Cuentas con ≥ 3 intentos fallidos en los últimos 5 minutos
    $suspiciousAccounts = DB::table('failed_attempt')
        ->where('created_at', '>=', now()->subMinutes(5))
        ->groupBy('login_input')
        ->havingRaw('COUNT(*) >= 3')
        ->select('login_input', DB::raw('COUNT(*) as total'))
        ->get();

    foreach ($suspiciousAccounts as $row) {
        Log::warning('BRUTE_FORCE_ACCOUNT_DETECTED', [
            'login'    => $row->login_input,
            'attempts' => $row->total,
            'window'   => '5min',
        ]);
    }

    $this->info("Alertas: {$suspiciousIps->count()} IPs, {$suspiciousAccounts->count()} cuentas.");
})->purpose('Detecta intentos de fuerza bruta y registra alertas en el log');

Schedule::command('security:alert-bruteforce')->everyFiveMinutes();