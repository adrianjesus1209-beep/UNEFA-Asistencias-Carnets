<?php

namespace App\Services\Coordinator;

use App\DAO\Contracts\AcademicPeriodDAOInterface;
use App\DAO\Contracts\ClassSessionDAOInterface;
use App\DAO\Contracts\SectionDAOInterface;
use App\DAO\Contracts\SectionEnrollmentDAOInterface;
use App\Support\Coordinator\CoordinatorMessages;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PeriodService
{
    public function __construct(
        private readonly AcademicPeriodDAOInterface $periodDAO,
        private readonly SectionDAOInterface $sectionDAO,
        private readonly ClassSessionDAOInterface $sessionDAO,
        private readonly SectionEnrollmentDAOInterface $enrollmentDAO,
    ) {}

    public function list(array $assignedCareers): array
    {
        if (!Schema::hasTable('academic_period')) {
            return [
                'ok'                => true,
                'has_active_period' => false,
                'active_period'     => null,
                'periods'           => [],
                'careers'           => [],
            ];
        }

        $rows = $this->periodDAO->allRows();

        $activeRow = $rows->first(function ($row) {
            return strtolower(trim((string) ($row->status ?? ''))) === 'active';
        });

        $periods = $rows->map(function ($row) {
            $isActive = strtolower(trim((string) ($row->status ?? ''))) === 'active';
            return [
                'id'         => (int) $row->id,
                'name'       => (string) ($row->period_name ?? $row->name ?? ('Período #' . $row->id)),
                'code'       => (string) ($row->period_code ?? $row->code ?? ''),
                'start_date' => $row->start_date ?? null,
                'end_date'   => $row->end_date ?? null,
                'status'     => (string) ($row->status ?? 'Inactive'),
                'is_active'  => $isActive,
            ];
        })->values()->all();

        $careers = collect($assignedCareers)->map(fn ($c) => [
            'career_id'     => (int) $c->id,
            'career_name'   => (string) ($c->career_name ?? 'Carrera'),
            'career_code'   => (string) ($c->career_code ?? ''),
            'period_id'     => $activeRow ? (int) $activeRow->id : null,
            'period_name'   => $activeRow ? (string) ($activeRow->period_name ?? $activeRow->name ?? '') : null,
            'period_status' => $activeRow ? 'Active' : 'Finished',
            'is_finished'   => $activeRow === null,
        ])->values()->all();

        return [
            'ok'                => true,
            'has_active_period' => $activeRow !== null,
            'active_period'     => $activeRow ? [
                'id'         => (int) $activeRow->id,
                'name'       => (string) ($activeRow->period_name ?? $activeRow->name ?? ('Período #' . $activeRow->id)),
                'code'       => (string) ($activeRow->period_code ?? $activeRow->code ?? ''),
                'start_date' => $activeRow->start_date ?? null,
                'end_date'   => $activeRow->end_date ?? null,
                'status'     => (string) ($activeRow->status ?? 'Active'),
                'is_active'  => true,
            ] : null,
            'periods'           => $periods,
            'careers'           => $careers,
        ];
    }

    public function store(array $data): array
    {
        if (!Schema::hasTable('academic_period')) {
            return ['ok' => false, 'message' => 'La tabla academic_period no está disponible.', 'status' => 500];
        }

        // 1) No puede haber más de un período activo
        if ($this->periodDAO->activeRow() !== null) {
            return ['ok' => false, 'message' => CoordinatorMessages::PERIOD_ACTIVE_EXISTS, 'status' => 422];
        }

        $cleanName = trim((string) ($data['name'] ?? ''));
        if ($cleanName === '') {
            return ['ok' => false, 'message' => 'El nombre del período es obligatorio.', 'status' => 422];
        }

        $cleanCode = strtoupper(trim((string) ($data['code'] ?? '')));
        if ($cleanCode === '') {
            $cleanCode = strtoupper(Str::slug($cleanName, '-'));
        }

        // 2) Evitar duplicado por nombre o código (aunque esté cerrado)
        $duplicateQuery = DB::table('academic_period');

        $hasPeriodName = Schema::hasColumn('academic_period', 'period_name');
        $hasName       = Schema::hasColumn('academic_period', 'name');
        $hasPeriodCode = Schema::hasColumn('academic_period', 'period_code');
        $hasCode       = Schema::hasColumn('academic_period', 'code');

        $duplicateQuery->where(function ($q) use (
            $cleanName,
            $cleanCode,
            $hasPeriodName,
            $hasName,
            $hasPeriodCode,
            $hasCode
        ) {
            $any = false;

            if ($hasPeriodName) {
                $q->whereRaw('LOWER(period_name) = ?', [mb_strtolower($cleanName)]);
                $any = true;
            }
            if ($hasName) {
                $any ? $q->orWhereRaw('LOWER(name) = ?', [mb_strtolower($cleanName)])
                     : $q->whereRaw('LOWER(name) = ?', [mb_strtolower($cleanName)]);
                $any = true;
            }
            if ($hasPeriodCode) {
                $any ? $q->orWhere('period_code', $cleanCode) : $q->where('period_code', $cleanCode);
                $any = true;
            }
            if ($hasCode) {
                $any ? $q->orWhere('code', $cleanCode) : $q->where('code', $cleanCode);
            }
        });

        if ($duplicateQuery->exists()) {
            return [
                'ok'      => false,
                'message' => "Ya existe un período registrado con el nombre o código \"{$cleanName}\". Usa uno diferente.",
                'status'  => 422,
            ];
        }

        $payload = [];
        if ($hasPeriodName) $payload['period_name'] = $cleanName;
        elseif ($hasName)   $payload['name']        = $cleanName;

        if ($hasPeriodCode) $payload['period_code'] = $cleanCode;
        elseif ($hasCode)   $payload['code']        = $cleanCode;

        if (Schema::hasColumn('academic_period', 'start_date')) {
            $payload['start_date'] = $data['start_date'] ?? now()->toDateString();
        }
        if (Schema::hasColumn('academic_period', 'end_date')) {
            $payload['end_date'] = $data['end_date'] ?? null;
        }
        if (Schema::hasColumn('academic_period', 'status')) {
            $payload['status'] = 'Active';
        }
        if (Schema::hasColumn('academic_period', 'created_at')) {
            $payload['created_at'] = now();
        }
        if (Schema::hasColumn('academic_period', 'updated_at')) {
            $payload['updated_at'] = now();
        }

        $periodId = $this->periodDAO->createActive($payload);

        return [
            'ok'                => true,
            'reset_form'        => true,
            'has_active_period' => true,
            'message'           => sprintf(CoordinatorMessages::PERIOD_CREATED, $cleanName),
            'data'              => [
                'id'        => (int) $periodId,
                'name'      => $cleanName,
                'code'      => $cleanCode,
                'status'    => 'Active',
                'is_active' => true,
            ],
            'status'            => 201,
        ];
    }

    public function close(int $careerId, ?int $periodId): array
    {
        if (!Schema::hasTable('academic_period')) {
            return ['ok' => false, 'message' => 'La tabla academic_period no está disponible.', 'status' => 500];
        }

        $activePeriod = $this->periodDAO->activeRow();
        if ($activePeriod === null) {
            return ['ok' => false, 'message' => CoordinatorMessages::PERIOD_NOT_ACTIVE, 'status' => 422];
        }

        if ($periodId !== null && (int) $activePeriod->id !== $periodId) {
            return ['ok' => false, 'message' => CoordinatorMessages::PERIOD_MISMATCH, 'status' => 422];
        }

        $targetPeriodId = (int) $activePeriod->id;
        $summary = [
            'sections_inactivated'    => 0,
            'sessions_closed'         => 0,
            'enrollments_inactivated' => 0,
        ];

        DB::transaction(function () use ($activePeriod, $targetPeriodId, $careerId, &$summary) {
            $this->periodDAO->close($targetPeriodId);

            // IDs de secciones a afectar (antes de inactivarlas)
            $sectionIds = DB::table('section as sec')
                ->leftJoin('subject as sub', 'sec.subject_id', '=', 'sub.id')
                ->where('sec.period_id', $targetPeriodId)
                ->where(function ($q) use ($careerId) {
                    $q->where('sub.career_id', $careerId)->orWhereNull('sub.career_id');
                })
                ->pluck('sec.id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            // Inactivar secciones: usa el DAO si existe el método; si no, fallback directo
            if (method_exists($this->sectionDAO, 'inactivateByPeriodAndCareer')) {
                $summary['sections_inactivated'] = $this->sectionDAO->inactivateByPeriodAndCareer($targetPeriodId, $careerId);
            } elseif (!empty($sectionIds) && Schema::hasColumn('section', 'status')) {
                $update = ['status' => 'Inactive'];
                if (Schema::hasColumn('section', 'updated_at')) {
                    $update['updated_at'] = now();
                }
                $summary['sections_inactivated'] = DB::table('section')
                    ->whereIn('id', $sectionIds)
                    ->update($update);
            }

            // Cerrar sesiones del período + secciones afectadas
            $summary['sessions_closed'] = $this->sessionDAO->closeByPeriodAndSections($targetPeriodId, $sectionIds);

            // Inactivar inscripciones
            $summary['enrollments_inactivated'] = $this->enrollmentDAO->inactivateByPeriodAndSections($targetPeriodId, $sectionIds);
        });

        $periodLabel = (string) ($activePeriod->period_name ?? $activePeriod->name ?? ('Período #' . $targetPeriodId));

        return [
            'ok'                => true,
            'has_active_period' => false,
            'active_period'     => null,
            'cascade_summary'   => $summary,
            'message'           => sprintf(CoordinatorMessages::PERIOD_CLOSED, $periodLabel),
            'status'            => 200,
        ];
    }
}