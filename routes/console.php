<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('attendance:close-daily', function () {
    $today = now()->toDateString();

    $openSessions = DB::table('class_session')
        ->where('status', 'Open')
        ->where('session_date', '<', $today)
        ->get();

    foreach ($openSessions as $session) {
        $enrolledIds = DB::table('section_enrollment')
            ->where('section_id', $session->section_id)
            ->where('period_id', $session->period_id)
            ->whereIn('status', ['Enrolled', 'Pending', 'Approved'])
            ->pluck('student_id');

        foreach ($enrolledIds as $studentId) {
            DB::table('attendance')->updateOrInsert(
                [
                    'session_id' => $session->id,
                    'student_id' => $studentId,
                ],
                [
                    'registered_by_id'    => $session->opened_by_id,
                    'attendance_status'   => 'Absent',
                    'registration_method' => 'Manual',
                    'observation'         => 'Inasistencia automática al cierre del día',
                    'recorded_at'         => now(),
                ]
            );
        }

        DB::table('class_session')
            ->where('id', $session->id)
            ->update([
                'status'   => 'Closed',
                'end_time' => $session->end_time ?? now()->toTimeString(),
            ]);
    }

    $this->info('Sesiones anteriores cerradas e inasistencias registradas.');
})->purpose('Marca como Absent a quienes no registraron asistencia al pasar el día');

Schedule::command('attendance:close-daily')->dailyAt('00:05');