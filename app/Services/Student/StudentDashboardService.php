<?php

namespace App\Services\Student;

use App\DAO\Contracts\AcademicPeriodDAOInterface;
use App\DAO\Contracts\AttendanceDAOInterface;
use App\DAO\Contracts\SectionEnrollmentDAOInterface;
use App\DAO\Contracts\UserAccountDAOInterface;
use App\Models\Attendance;
use App\Models\Section;
use App\Support\StudentMessages;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Servicio del modulo Estudiante.
 *
 * Delega el acceso a datos a los DAOs y se enfoca en orquestar datos,
 * metricas, sanitizacion y almacenamiento de archivos.
 *
 * NO contiene SQL directo (DB::table) ni mensajes de error/éxito hardcodeados.
 */
class StudentDashboardService
{
    public const ROLE_STUDENT = 'Student';

    public function __construct(
        private readonly UserAccountDAOInterface $userAccountDAO,
        private readonly AcademicPeriodDAOInterface $academicPeriodDAO,
        private readonly SectionEnrollmentDAOInterface $sectionEnrollmentDAO,
        private readonly AttendanceDAOInterface $attendanceDAO
    ) {}

    // ────────────────────────────────────────────────────────────
    // Autenticación / autorización
    // ────────────────────────────────────────────────────────────

    public function resolveAuthenticatedStudentId(Request $request): ?int
    {
        $sanctumUserId = $request->user()?->id;
        if (is_numeric($sanctumUserId) && (int) $sanctumUserId > 0) {
            return (int) $sanctumUserId;
        }

        $authId = Auth::id();
        if (is_numeric($authId) && (int) $authId > 0) {
            return (int) $authId;
        }

        foreach (['user_id', 'auth_user_id'] as $sessionKey) {
            $sessionId = $request->session()->get($sessionKey);
            if (is_numeric($sessionId) && (int) $sessionId > 0) {
                return (int) $sessionId;
            }
        }

        return null;
    }

    public function hasActiveStudentRole(int $userId): bool
    {
        return $this->userAccountDAO->hasActiveStudentRole($userId);
    }

    public function studentOwnsSession(int $studentId, int $sessionId): bool
    {
        return $this->userAccountDAO->studentOwnsSession($studentId, $sessionId);
    }

    public function justificationStoredStatus(): string
    {
        return StudentMessages::justificationStored();
    }

    // ────────────────────────────────────────────────────────────
    // Dashboard (Blade)
    // ────────────────────────────────────────────────────────────

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getDashboardData(int $studentId, array $filters = []): array
    {
        $account = $this->userAccountDAO->findStudentWithProfileAndCareer($studentId);
        abort_if($account === null, 403, StudentMessages::accessDenied());

        $profile = $account->profile;
        $career = $profile?->career;
        $studentRole = $account->roles->first();

        $periods = $this->academicPeriodDAO->all()
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'nombre' => StudentInputSanitizer::plainText((string) $row->period_name, 50),
                'estado' => StudentInputSanitizer::plainText((string) $row->status, 20),
            ])
            ->all();

        $candidatePeriod = $this->resolveSelectedPeriod(
            $periods,
            isset($filters['period_id']) ? (int) $filters['period_id'] : null
        );

        $resolvedPeriodId = $candidatePeriod['id'] ?? null;

        $enrollments = $resolvedPeriodId !== null
            ? $this->sectionEnrollmentDAO->enrolledSectionsWithSubjects($studentId, (int) $resolvedPeriodId)
            : collect();

        $filteredEnrollments = $enrollments
            ->filter(function ($enrollment) use ($filters): bool {
                $subject = $enrollment->section?->subject;

                if (! empty($filters['subject_code']) && strtoupper((string) $subject?->subject_code) !== strtoupper((string) $filters['subject_code'])) {
                    return false;
                }

                if (! empty($filters['status']) && (string) $enrollment->status !== (string) $filters['status']) {
                    return false;
                }

                return true;
            })
            ->sortBy([
                fn ($a, $b) => ($a->section?->subject?->display_order ?? 1) <=> ($b->section?->subject?->display_order ?? 1),
                fn ($a, $b) => strcmp((string) ($a->section?->subject?->subject_code ?? ''), (string) ($b->section?->subject?->subject_code ?? '')),
            ])
            ->values();

        // Solo se considera período activo/inscrito si el estudiante tiene materias en ese período
        $hasEnrolledSubjects = $filteredEnrollments->isNotEmpty();
        $activePeriod = $hasEnrolledSubjects ? $candidatePeriod : null;

        $sectionIds = $filteredEnrollments->pluck('section_id')->filter()->unique()->values()->all();

        $sessionCounts = $this->userAccountDAO->sessionCountsBySections($sectionIds);
        $attendedCounts = $this->userAccountDAO->attendedCountsByStudentAndSections($studentId, $sectionIds);

        $sectionsById = $sectionIds !== []
            ? Section::query()
                ->whereIn('id', $sectionIds)
                ->get(['id', 'day_of_week', 'start_time', 'end_time', 'classroom'])
                ->keyBy('id')
            : collect();

        $totalSessionsAll = 0;
        $totalAttendedAll = 0;
        $grades = [];
        $asignaturas = [];

        foreach ($filteredEnrollments as $enrollment) {
            $section = $enrollment->section;
            $subject = $section?->subject;
            $teacherProfile = $section?->teacher?->profile;

            $sectionId = (int) $enrollment->section_id;
            $dbSection = $sectionsById->get($sectionId);

            $totalSessions = (int) ($sessionCounts[$sectionId] ?? 0);
            $attendedSessions = min($totalSessions, (int) ($attendedCounts[$sectionId] ?? 0));

            $totalSessionsAll += $totalSessions;
            $totalAttendedAll += $attendedSessions;

            $percentage = $totalSessions > 0
                ? (int) round(($attendedSessions / $totalSessions) * 100)
                : 100;

            if ((int) $enrollment->final_grade > 0) {
                $grades[] = (int) $enrollment->final_grade;
            }

            [$barra, $texto, $estado] = $this->resolveAttendanceStyling($percentage);

            $teacherName = StudentInputSanitizer::plainText(
                trim('Prof. ' . ($teacherProfile?->first_name ?? '') . ' ' . ($teacherProfile?->last_name ?? '')),
                120
            );

            $rawDay = (string) ($section?->day_of_week ?? $dbSection?->day_of_week ?? '');
            $rawStart = (string) ($section?->start_time ?? $dbSection?->start_time ?? '');
            $rawEnd = (string) ($section?->end_time ?? $dbSection?->end_time ?? '');
            $classroom = (string) ($section?->classroom ?? $dbSection?->classroom ?? '');

            $dayLabel = $this->translateDayOfWeek($rawDay);
            $startShort = $this->formatTimeShort($rawStart);
            $endShort = $this->formatTimeShort($rawEnd);

            $timeRange = ($startShort !== '' && $endShort !== '')
                ? $startShort . ' - ' . $endShort
                : ($startShort ?: $endShort);

            $scheduleText = trim(implode(' ', array_filter([$dayLabel, $timeRange])));

            $asignaturas[] = [
                'section_id' => $sectionId,
                'codigo' => StudentInputSanitizer::plainText((string) ($subject?->subject_code ?? ''), 20),
                'nombre' => StudentInputSanitizer::plainText((string) ($subject?->subject_name ?? ''), 100),
                'seccion' => StudentInputSanitizer::plainText((string) ($section?->section_name ?? ''), 30),
                'profesor' => $teacherName,
                'aula' => StudentInputSanitizer::plainText($classroom, 50),
                'horario' => StudentInputSanitizer::plainText($scheduleText, 100),
                'day_of_week' => StudentInputSanitizer::plainText($dayLabel, 30),
                'start_time' => StudentInputSanitizer::plainText($startShort, 20),
                'end_time' => StudentInputSanitizer::plainText($endShort, 20),
                'porcentaje' => $percentage,
                'asistidas' => $attendedSessions . '/' . $totalSessions . ' asistidas',
                'barra' => $barra,
                'texto' => $texto,
                'estado' => $estado,
            ];
        }

        $globalAttendance = $totalSessionsAll > 0
            ? round(($totalAttendedAll / $totalSessionsAll) * 100, 1)
            : 0.0;

        $averageGrade = $grades !== []
            ? number_format(array_sum($grades) / count($grades), 2, '.', '')
            : '0.00';

        $absentSessions = $this->attendanceDAO
            ->historyByStudent($studentId, 50)
            ->filter(function (Attendance $attendance) use ($activePeriod): bool {
                if ($attendance->attendance_status !== 'Absent') {
                    return false;
                }

                if ($activePeriod === null) {
                    return false;
                }

                return (int) ($attendance->session?->period_id ?? 0) === (int) $activePeriod['id'];
            })
            ->take(15)
            ->values()
            ->map(function (Attendance $attendance): array {
                $session = $attendance->session;
                $subject = $session?->section?->subject;
                $dateStr = $session?->session_date?->format('Y-m-d') ?? (string) ($session?->session_date ?? '');
                $code = (string) ($subject?->subject_code ?? '');
                $name = (string) ($subject?->subject_name ?? '');

                return [
                    'id' => (int) $attendance->session_id,
                    'fecha' => StudentInputSanitizer::plainText($dateStr, 20),
                    'etiqueta' => StudentInputSanitizer::plainText(
                        $code . ' · ' . $name . ' (' . $dateStr . ')',
                        160
                    ),
                ];
            })
            ->all();

        $justificativos = $this->userAccountDAO->documentsByUser($studentId, 10)
            ->map(fn (object $doc): array => [
                'id' => (int) $doc->id,
                'archivo' => StudentInputSanitizer::plainText((string) $doc->file_name, 120),
                'tipo' => StudentInputSanitizer::plainText((string) $doc->file_type, 20),
                'estado' => StudentInputSanitizer::plainText((string) $doc->status, 20),
                'observaciones' => StudentInputSanitizer::plainText((string) $doc->observations, 500),
                'fecha' => StudentInputSanitizer::plainText((string) $doc->uploaded_at, 30),
            ])
            ->all();

        $fullName = StudentInputSanitizer::plainText(
            implode(' ', array_filter([
                $profile?->first_name,
                $profile?->middle_name,
                $profile?->last_name,
                $profile?->second_last_name,
            ])),
            200
        );

        $formattedCedula = StudentInputSanitizer::formatCedula(
            (string) ($profile?->id_type ?? 'V'),
            (string) ($profile?->id_number ?? '')
        );

        $careerName = StudentInputSanitizer::plainText((string) ($career?->career_name ?? 'Sin carrera asignada'), 100);
        $semesterOrdinal = $this->formatSemesterOrdinal((int) ($profile?->current_semester ?? 1));
        $periodName = $activePeriod['nombre'] ?? 'Sin período inscrito';
        $hasDragged = (bool) ($profile?->has_dragged_subjects ?? false);
        $credentialNumber = StudentInputSanitizer::plainText(
            $studentRole?->pivot?->credential_number ?: 'UNEFA-EST-' . str_pad((string) $studentId, 5, '0', STR_PAD_LEFT),
            50
        );
        $qrToken = StudentInputSanitizer::plainText((string) $account->qr_token, 128);

        return [
            'estudiante' => [
                'nombre' => $fullName,
                'cedula' => $formattedCedula,
                'carrera' => $careerName,
                'carrera_mayusculas' => mb_strtoupper($careerName, 'UTF-8'),
                'semestre_ordinal' => $semesterOrdinal,
                'departamento' => $careerName . ' · ' . $semesterOrdinal . ' Semestre',
                'subtitulo' => $hasEnrolledSubjects ? 'Matrícula Oficial ' . $periodName : 'Sin matrícula inscrita',
                'insignia' => $hasDragged ? 'ESTUDIANTE CON ARRASTRE' : 'ESTUDIANTE REGULAR',
                'condicion' => $hasDragged ? 'CONDICIÓN: REGULAR CON ARRASTRE' : 'CONDICIÓN: REGULAR ACTIVO',
                'matricula' => $credentialNumber,
                'qr_token' => $qrToken,
                'qr_resumen' => mb_substr($qrToken, 0, 18, 'UTF-8'),
                'foto' => StudentInputSanitizer::plainText((string) ($profile?->profile_picture ?? ''), 255),
            ],
            'periodo' => [
                'id' => $activePeriod['id'] ?? null,
                'nombre' => $periodName,
            ],
            'periodos' => $periods,
            'filtros' => [
                'period_id' => $activePeriod['id'] ?? null,
                'subject_code' => StudentInputSanitizer::plainText((string) ($filters['subject_code'] ?? ''), 20),
                'status' => StudentInputSanitizer::plainText((string) ($filters['status'] ?? ''), 20),
            ],
            'metricas' => [
                'semestre' => $semesterOrdinal,
                'materias_inscritas' => (string) count($asignaturas),
                'promedio_general' => $averageGrade,
                'asistencia_global' => $globalAttendance,
                'asistencia_global_texto' => number_format($globalAttendance, 1, '.', '') . '%',
                'es_solvente' => $hasEnrolledSubjects && $globalAttendance >= 75.0 && ! $hasDragged,
            ],
            'asignaturas' => $asignaturas,
            'sesionesAusentes' => $absentSessions,
            'justificativos' => $justificativos,
        ];
    }

    // ────────────────────────────────────────────────────────────
    // Payload móvil (/api/v1/me)
    // ────────────────────────────────────────────────────────────

    /**
     * Construye el payload estructurado para el endpoint /api/v1/me de la app móvil.
     *
     * @return array<string, mixed>
     */
    public function getMobileMeData(int $studentId): array
    {
        $dashboard = $this->getDashboardData($studentId, []);

        $enrollments = array_map(static function (array $item): array {
            $parts = explode('/', (string) ($item['asistidas'] ?? '0/0'));
            $attended = (int) ($parts[0] ?? 0);
            $total = (int) preg_replace('/\D+/', '', (string) ($parts[1] ?? '0'));

            return [
                'section_id' => $item['section_id'] ?? null,
                'subject_code' => $item['codigo'] ?? '',
                'subject_name' => $item['nombre'] ?? '',
                'section_name' => $item['seccion'] ?? '',
                'teacher_name' => $item['profesor'] ?? '',
                'classroom' => $item['aula'] ?? '',
                'schedule' => $item['horario'] ?? '',
                'day_of_week' => $item['day_of_week'] ?? '',
                'start_time' => $item['start_time'] ?? '',
                'end_time' => $item['end_time'] ?? '',
                'attendance_percentage' => (float) ($item['porcentaje'] ?? 0),
                'attended_sessions' => $attended,
                'total_sessions' => $total,
            ];
        }, $dashboard['asignaturas'] ?? []);

        $hasEnrollments = count($enrollments) > 0;
        $periodId = $hasEnrollments ? ($dashboard['periodo']['id'] ?? null) : null;
        $rawPeriodName = $hasEnrollments ? trim((string) ($dashboard['periodo']['nombre'] ?? '')) : '';
        $hasActivePeriod = $hasEnrollments
            && $periodId !== null
            && $rawPeriodName !== ''
            && mb_strtolower($rawPeriodName, 'UTF-8') !== 'sin período inscrito'
            && mb_strtolower($rawPeriodName, 'UTF-8') !== 'sin periodo inscrito'
            && mb_strtolower($rawPeriodName, 'UTF-8') !== 'sin período activo'
            && mb_strtolower($rawPeriodName, 'UTF-8') !== 'sin periodo activo';

        $activePeriodPayload = $hasActivePeriod
            ? [
                'id' => (int) $periodId,
                'name' => $rawPeriodName,
                'period_name' => $rawPeriodName,
                'nombre' => $rawPeriodName,
            ]
            : null;

        return [
            'enrollments' => $enrollments,
            'gpa' => (float) ($dashboard['metricas']['promedio_general'] ?? 0),
            'attendance_rate' => (float) ($dashboard['metricas']['asistencia_global'] ?? 0),
            'active_period' => $activePeriodPayload,
            'current_period' => $activePeriodPayload,
            'current_period_name' => $hasActivePeriod ? $rawPeriodName : null,
        ];
    }

    // ────────────────────────────────────────────────────────────
    // Carnet / foto
    // ────────────────────────────────────────────────────────────

    /**
     * Guarda la fotografía del carnet del estudiante y actualiza profile_picture.
     *
     * @return array{path: string, url: string}
     */
    public function storeCarnetPhoto(int $studentId, UploadedFile $photo, int $rotation = 0): array
    {
        $account = $this->userAccountDAO->findStudentWithProfileAndCareer($studentId);
        abort_if(
            $account === null || $account->profile === null,
            404,
            StudentMessages::profileNotFound()
        );

        $extension = strtolower($photo->getClientOriginalExtension() ?: $photo->extension() ?: 'jpg');
        if (! in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
            $extension = 'jpg';
        }

        $fileName = 'carnet_' . $studentId . '_' . Str::uuid()->toString() . '.' . $extension;
        $storedPath = $photo->storeAs('carnets/student_' . $studentId, $fileName, 'public');

        if (! is_string($storedPath) || $storedPath === '') {
            abort(500, StudentMessages::carnetPhotoStoreFailed());
        }

        $previousPath = (string) ($account->profile->profile_picture ?? '');
        if ($previousPath !== '' && ! str_starts_with($previousPath, 'http')) {
            Storage::disk('public')->delete($previousPath);
        }

        $account->profile->profile_picture = $storedPath;
        $account->profile->save();

        return [
            'path' => $storedPath,
            'url' => url(Storage::url($storedPath)),
        ];
    }

    // ────────────────────────────────────────────────────────────
    // Justificaciones
    // ────────────────────────────────────────────────────────────

    /**
     * @param  array<string, mixed>  $validated
     */
    public function storeJustification(int $studentId, array $validated, UploadedFile $file): int
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $safeOriginalName = StudentInputSanitizer::plainText((string) $file->getClientOriginalName(), 200);
        if ($safeOriginalName === '') {
            $safeOriginalName = 'justificativo.' . $extension;
        }

        $storedFileName = Str::uuid()->toString() . '.' . $extension;
        $storedPath = $file->storeAs('justificativos/student_' . $studentId, $storedFileName, 'local');

        $observations = StudentInputSanitizer::plainText((string) ($validated['observations'] ?? ''), 500);
        if (! empty($validated['session_id'])) {
            $prefix = '[Sesión #' . (int) $validated['session_id'] . '] ';
            $observations = mb_substr($prefix . $observations, 0, 500, 'UTF-8');
        }

        return $this->userAccountDAO->createDocument([
            'user_id' => $studentId,
            'file_name' => $safeOriginalName,
            'file_path' => StudentInputSanitizer::plainText((string) $storedPath, 255),
            'file_type' => StudentInputSanitizer::plainText((string) $validated['file_type'], 20),
            'status' => 'Pending',
            'observations' => $observations,
            'uploaded_at' => now(),
        ]);
    }

    // ────────────────────────────────────────────────────────────
    // Historial de asistencia (por sección)
    // ────────────────────────────────────────────────────────────

    public function getSubjectAttendanceHistory(int $studentId, int $sectionId): array
    {
        $periodId = (int) ($this->academicPeriodDAO->active()?->id ?? 1);

        $isEnrolled = $this->sectionEnrollmentDAO->enrolledSectionsWithSubjects($studentId, $periodId)
            ->where('section_id', $sectionId)
            ->isNotEmpty();

        if (! $isEnrolled) {
            abort(403, StudentMessages::unauthorizedSubject());
        }

        $history = $this->attendanceDAO->historyByStudentAndSection($studentId, $sectionId);

        return $history->map(function (Attendance $attendance) {
            $session = $attendance->session;
            $date = $session?->session_date?->format('Y-m-d') ?? 'Fecha desconocida';

            $statusMap = [
                'Present' => 'Asistió',
                'Absent' => 'Ausente',
                'Late' => 'Retardo',
                'Excused' => 'Justificado',
            ];

            $statusColor = match ($attendance->attendance_status) {
                'Present' => 'green',
                'Absent' => 'red',
                'Late' => 'amber',
                'Excused' => 'blue',
                default => 'slate',
            };

            return [
                'id' => $attendance->id,
                'date' => $date,
                'status' => $statusMap[$attendance->attendance_status] ?? $attendance->attendance_status,
                'status_raw' => $attendance->attendance_status,
                'color' => $statusColor,
                'method' => $attendance->registration_method,
            ];
        })->toArray();
    }

    // ────────────────────────────────────────────────────────────
    // Resumen de asistencia (endpoint móvil)
    // ────────────────────────────────────────────────────────────

    public function getAttendanceOverview(int $studentId, float $solvencyThreshold = 75.0): array
    {
        $mobileData = $this->getMobileMeData($studentId);
        $rawEnrollments = $mobileData['enrollments'] ?? [];

        $enrollments = collect($rawEnrollments)->map(function ($entry) {
            $item = is_array($entry) ? $entry : (array) $entry;
            $subject = is_array($item['subject'] ?? null) ? $item['subject'] : [];
            $section = is_array($item['section'] ?? null) ? $item['section'] : [];

            $totalSessions = (int) ($item['total_sessions'] ?? $section['total_sessions'] ?? 0);
            $attendedSessions = (int) ($item['attended_sessions'] ?? $section['attended_sessions'] ?? 0);
            $hoursPerSession = max(1, (int) ($item['hours_per_session'] ?? $section['hours_per_session'] ?? 2));

            $percentage = isset($item['attendance_percentage'])
                ? round((float) $item['attendance_percentage'], 1)
                : ($totalSessions > 0 ? round(($attendedSessions / $totalSessions) * 100, 1) : 0.0);

            return [
                'section_id' => (int) ($item['section_id'] ?? $section['id'] ?? 0),
                'subject_code' => (string) ($item['subject_code'] ?? $subject['subject_code'] ?? ''),
                'subject_name' => (string) ($item['subject_name'] ?? $subject['subject_name'] ?? ''),
                'section_name' => (string) ($item['section_name'] ?? $section['section_name'] ?? ''),
                'teacher_name' => (string) ($item['teacher_name'] ?? $section['teacher_name'] ?? ''),
                'classroom' => $item['classroom'] ?? $section['classroom'] ?? null,
                'attendance_percentage' => $percentage,
                'attended_sessions' => $attendedSessions,
                'total_sessions' => $totalSessions,
                'attended_hours' => (int) ($item['attended_hours'] ?? ($attendedSessions * $hoursPerSession)),
                'total_hours' => (int) ($item['total_hours'] ?? ($totalSessions * $hoursPerSession)),
            ];
        })->values();

        $count = $enrollments->count();

        return [
            'summary' => [
                'global_percentage' => isset($mobileData['attendance_rate'])
                    ? round((float) $mobileData['attendance_rate'], 1)
                    : ($count > 0 ? round($enrollments->avg('attendance_percentage'), 1) : 0.0),
                'attended_hours' => (int) $enrollments->sum('attended_hours'),
                'total_hours' => (int) $enrollments->sum('total_hours'),
                'solvent_subjects' => $enrollments->filter(
                    fn ($row) => $row['total_sessions'] > 0 && $row['attendance_percentage'] >= $solvencyThreshold
                )->count(),
                'critical_absences' => $enrollments->filter(
                    fn ($row) => $row['total_sessions'] > 0 && $row['attendance_percentage'] < $solvencyThreshold
                )->count(),
            ],
            'enrollments' => $enrollments->all(),
        ];
    }

    // ────────────────────────────────────────────────────────────
    // Helpers privados (sin SQL, solo presentación)
    // ────────────────────────────────────────────────────────────

    private function translateDayOfWeek(string $day): string
    {
        return match (strtolower(trim($day))) {
            'monday', 'lunes' => 'Lunes',
            'tuesday', 'martes' => 'Martes',
            'wednesday', 'miércoles', 'miercoles' => 'Miércoles',
            'thursday', 'jueves' => 'Jueves',
            'friday', 'viernes' => 'Viernes',
            'saturday', 'sábado', 'sabado' => 'Sábado',
            'sunday', 'domingo' => 'Domingo',
            default => trim($day),
        };
    }

    private function formatTimeShort(string $time): string
    {
        $trimmed = trim($time);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/^(\d{2}:\d{2})(?::\d{2})?$/', $trimmed, $matches)) {
            return $matches[1];
        }

        return $trimmed;
    }

    /**
     * @param  array<int, array{id: int, nombre: string, estado: string}>  $periods
     * @return array{id: int, nombre: string, estado: string}|null
     */
    private function resolveSelectedPeriod(array $periods, ?int $requestedPeriodId): ?array
    {
        if ($periods === []) {
            return null;
        }

        if ($requestedPeriodId !== null && $requestedPeriodId > 0) {
            foreach ($periods as $period) {
                if ($period['id'] === $requestedPeriodId) {
                    return $period;
                }
            }

            return null;
        }

        foreach ($periods as $period) {
            if ($period['estado'] === 'Active') {
                return $period;
            }
        }

        return null;
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function resolveAttendanceStyling(int $percentage): array
    {
        if ($percentage >= 90) {
            return ['bg-unefa-green', 'text-emerald-700', 'success'];
        }

        if ($percentage >= 75) {
            return ['bg-unefa-goldDark', 'text-amber-700', 'warning'];
        }

        return ['bg-slate-500', 'text-slate-700', 'info'];
    }

    private function formatSemesterOrdinal(int $semester): string
    {
        return match ($semester) {
            1 => '1ro',
            2 => '2do',
            3 => '3ro',
            4 => '4to',
            5 => '5to',
            6 => '6to',
            7 => '7mo',
            8 => '8vo',
            9 => '9no',
            default => $semester > 0 ? $semester . 'mo' : '1ro',
        };
    }
}