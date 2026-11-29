<?php

namespace App\Http\Controllers;

use App\DAO\Contracts\AcademicPeriodDAOInterface;
use App\DAO\Contracts\AttendanceDAOInterface;
use App\DAO\Contracts\AuditLogDAOInterface;
use App\DAO\Contracts\ClassSessionDAOInterface;
use App\DAO\Contracts\SectionDAOInterface;
use App\DAO\Contracts\UserAccountDAOInterface;
use App\Http\Requests\Teacher\TeacherDashboardRequest;
use App\Support\AuthMessages;
use App\Support\Sanitizer;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function __construct(
        private readonly UserAccountDAOInterface $userDAO,
        private readonly AcademicPeriodDAOInterface $periodDAO,
        private readonly SectionDAOInterface $sectionDAO,
        private readonly ClassSessionDAOInterface $sessionDAO,
        private readonly AttendanceDAOInterface $attendanceDAO,
        private readonly AuditLogDAOInterface $auditLogDAO,
    ) {}

    public function index(TeacherDashboardRequest $request): View
    {
        $user = $request->user();
        abort_if($user === null, 403, AuthMessages::unauthenticated());

        $period = $this->periodDAO->active();
        abort_if($period === null, 403, AuthMessages::noActivePeriod());

        // Solo secciones activas pertenecientes al docente autenticado
        $sections = $this->sectionDAO->activeSectionsByTeacher((int) $user->id, (int) $period->id);

        $sectionCards = $sections->map(function ($section) {
            $stats = $this->attendanceDAO->statisticsBySection((int) $section->id);
            $rate = (float) ($stats['attendance_rate'] ?? 0);

            return [
                'id'          => (int) $section->id,
                'nombre'      => $section->section_name,
                'seccion'     => $section->section_name,
                'materia'     => $section->subject?->subject_name ?? 'Materia',
                'codigo'      => $section->subject?->subject_code ?? 'N/A',
                'aula'        => $section->classroom,
                'horario'     => $this->formatSchedule($section),
                'estudiantes' => (int) ($stats['students'] ?? 0),
                'rate_raw'    => $rate,
                'asistencia'  => number_format($rate, 1) . '%',
            ];
        });

        $totalSections = $sectionCards->count();
        $totalStudents = (int) $sectionCards->sum('estudiantes');
        $globalRate = $totalSections > 0
            ? number_format((float) $sectionCards->avg('rate_raw'), 1) . '%'
            : '0.0%';

        $totalSessions = $this->sessionDAO->countSessionsByTeacher((int) $user->id, (int) $period->id);
        $profile = $user->profile;

        $bannerData = [
            'nombre'       => Sanitizer::clean($profile?->getFullNameAttribute() ?? $user->username) ?? 'Docente',
            'cedula'       => strtoupper((string) ($profile?->id_type ?? 'V')) . '-' . (Sanitizer::cedula((string) ($profile?->id_number ?? '')) ?? '00000000'),
            'departamento' => Sanitizer::clean((string) ($profile?->job_title ?? 'Dpto. Académico')) ?? 'Dpto. Académico',
            'subtitulo'    => 'Dedicación Exclusiva',
            'matricula'    => 'DOC-UNEFA-' . str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
        ];

        $this->auditLogDAO->log(
            (int) $user->id,
            'teacher.dashboard.view',
            'Consulta panel docente',
            $request->ip()
        );

        return view('dashboard.teacher', [
            'bannerData'    => $bannerData,
            'sectionCards'  => $sectionCards,
            'totalSections' => $totalSections,
            'totalStudents' => $totalStudents,
            'globalRate'    => $globalRate,
            'totalSessions' => $totalSessions,
            'period'        => $period,
        ]);
    }

    private function formatSchedule($section): string
    {
        $days = [
            'Monday' => 'Lun', 'Tuesday' => 'Mar', 'Wednesday' => 'Mié',
            'Thursday' => 'Jue', 'Friday' => 'Vie', 'Saturday' => 'Sáb', 'Sunday' => 'Dom',
        ];
        $day = $days[$section->day_of_week] ?? $section->day_of_week;
        return "{$day} " . substr((string) $section->start_time, 0, 5) . ' - ' . substr((string) $section->end_time, 0, 5);
    }
}