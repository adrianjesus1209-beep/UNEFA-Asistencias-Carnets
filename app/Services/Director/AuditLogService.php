<?php

namespace App\Services\Director;

use App\Support\DirectorMessages;
use Illuminate\Support\Facades\DB;

class AuditLogService
{
    /**
     * Devuelve logs paginados + catálogo de acciones para filtros.
     */
    public function paginate(array $filters): array
    {
        $actionLabels  = DirectorMessages::ACTION_LABELS;
        $actionFilter  = trim((string) ($filters['action'] ?? ''));
        $search        = trim((string) ($filters['search'] ?? ''));
        $page          = max(1, (int) ($filters['page'] ?? 1));
        $perPage       = min(50, max(5, (int) ($filters['per_page'] ?? 10)));

        $query = DB::table('audit_log as al')
            ->leftJoin('user_account as ua', 'ua.id', '=', 'al.user_id')
            ->leftJoin('profile as p', 'p.id', '=', 'ua.profile_id')
            ->select([
                'al.id', 'al.user_id', 'al.action', 'al.detail',
                'al.ip_address', 'al.created_at',
                'ua.username', 'ua.email',
                'p.first_name', 'p.last_name', 'p.id_type', 'p.id_number',
            ])
            ->orderByDesc('al.created_at')
            ->orderByDesc('al.id');

        if ($actionFilter !== '' && strtoupper($actionFilter) !== 'ALL') {
            $query->where('al.action', $actionFilter);
        }

        if ($search !== '') {
            $searchLower = mb_strtolower($search);
            $matchingActions = collect($actionLabels)
                ->filter(fn ($label) => str_contains(mb_strtolower($label), $searchLower))
                ->keys()
                ->all();

            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like, $matchingActions) {
                $q->where('al.action', 'like', $like)
                    ->orWhere('al.detail', 'like', $like)
                    ->orWhere('al.ip_address', 'like', $like)
                    ->orWhere('ua.username', 'like', $like)
                    ->orWhere('ua.email', 'like', $like)
                    ->orWhere('p.first_name', 'like', $like)
                    ->orWhere('p.last_name', 'like', $like)
                    ->orWhere('p.id_number', 'like', $like);

                if (! empty($matchingActions)) {
                    $q->orWhereIn('al.action', $matchingActions);
                }
            });
        }

        $total    = (clone $query)->count('al.id');
        $lastPage = max(1, (int) ceil($total / $perPage));
        $safePage = min($page, $lastPage);

        $rows = $query->forPage($safePage, $perPage)->get();

        $logs = $rows->map(fn ($row) => $this->formatLogRow($row, $actionLabels))->values()->all();

        $rawActions = DB::table('audit_log')
            ->select('action')->distinct()->orderBy('action')
            ->pluck('action')->values()->all();

        $actions = collect($rawActions)->map(fn ($act) => [
            'value' => (string) $act,
            'label' => $actionLabels[(string) $act] ?? str_replace(['_', '.'], ' ', (string) $act),
        ])->values()->all();

        return [
            'logs'       => $logs,
            'actions'    => $actions,
            'pagination' => [
                'total'     => $total,
                'page'      => $safePage,
                'per_page'  => $perPage,
                'last_page' => $lastPage,
            ],
        ];
    }

    private function formatLogRow(object $row, array $actionLabels): array
    {
        $fullName = trim(((string) ($row->first_name ?? '')) . ' ' . ((string) ($row->last_name ?? '')));
        $actor = $fullName !== ''
            ? $fullName
            : ((string) ($row->username ?? ($row->user_id ? "Usuario #{$row->user_id}" : 'Sistema')));

        $cedula = $row->id_number
            ? ((string) ($row->id_type ?? 'V')) . '-' . (string) $row->id_number
            : null;

        $actionKey   = (string) $row->action;
        $actionLabel = $actionLabels[$actionKey] ?? str_replace(['_', '.'], ' ', $actionKey);

        return [
            'id'           => (int) $row->id,
            'user_id'      => $row->user_id ? (int) $row->user_id : null,
            'actor'        => $actor,
            'cedula'       => $cedula,
            'action'       => $actionKey,
            'action_label' => $actionLabel,
            'detail'       => $row->detail !== null ? (string) $row->detail : '',
            'ip_address'   => $row->ip_address !== null ? (string) $row->ip_address : '',
            'created_at'   => (string) $row->created_at,
        ];
    }
}