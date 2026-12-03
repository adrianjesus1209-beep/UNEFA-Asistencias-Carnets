<?php

namespace App\Http\Controllers;

use App\Http\Requests\Director\AssignCoordinatorRequest;
use App\Http\Requests\Director\DirectorDashboardRequest;
use App\Http\Requests\Director\StoreCareerRequest;
use App\Http\Requests\Director\StoreCoordinatorRequest;
use App\Services\Director\DirectorDashboardService;
use App\Support\AuthMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DirectorController extends Controller
{
    public function __construct(
        private readonly DirectorDashboardService $dashboardService,
    ) {}

    public function index(DirectorDashboardRequest $request): View
    {
        $userId = $this->dashboardService->resolveAuthenticatedUserId($request);
        abort_if(
            $userId === null || ! $this->dashboardService->hasAuthorizedDirectorRole($userId),
            403,
            AuthMessages::unauthorizedDashboard()
        );

        $data = $this->dashboardService->getDashboardData($userId, $request->validated());

        return view('dashboard.director', $data);
    }

    public function assignCoordinator(AssignCoordinatorRequest $request): RedirectResponse
    {
        $userId = $this->dashboardService->resolveAuthenticatedUserId($request);
        abort_if(
            $userId === null || ! $this->dashboardService->hasAuthorizedDirectorRole($userId),
            403,
            AuthMessages::unauthorizedDashboard()
        );

        $validated = $request->validated();
        $result = $this->dashboardService->assignCoordinator(
            $userId,
            (int) $validated['career_id'],
            (int) $validated['coordinator_id'],
            (string) $request->ip()
        );

        if (! $result['ok']) {
            return redirect()
                ->route('dashboard.director')
                ->withErrors(['coordinator_id' => $result['message']])
                ->withInput();
        }

        return redirect()
            ->route('dashboard.director')
            ->with('director_status', $result['message']);
    }

    public function summary(DirectorDashboardRequest $request): JsonResponse
    {
        $user =$request->user();
        abort_if(
            $user === null || ! $this->dashboardService->hasAuthorizedDirectorRole((int)$user->id),
            403,
            AuthMessages::unauthorizedDashboard()
        );

        $validated = $request->validated();$data = $this->dashboardService->getDashboardData((int)$user->id, [
            'period_id' => $validated['period_id'] ?? null,
        ]);

        return response()->json($data);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $user =$request->user();
        abort_if(
            $user === null || ! $this->dashboardService->hasAuthorizedDirectorRole((int)$user->id),
            403,
            AuthMessages::unauthorizedDashboard()
        );

        $actionLabels = [
            'LOGIN_SUCCESS'                   => 'Inicio de sesión (Web)',
            'LOGIN_FAILED'                    => 'Intento fallido de sesión (Web)',
            'LOGOUT'                          => 'Cierre de sesión (Web)',
            'API_LOGIN_SUCCESS'               => 'Inicio de sesión (App)',
            'API_LOGIN_FAILED'                => 'Intento fallido de sesión (App)',
            'API_LOGOUT'                      => 'Cierre de sesión (App)',
            'teacher.dashboard.view'          => 'Consulta de panel docente',
            'coordinator.dashboard.view'      => 'Consulta de panel de coordinación',
            'DIRECTOR_REGISTER_COORDINATOR'   => 'Registro de coordinador',
            'DIRECTOR_ASSIGN_COORDINATOR'     => 'Asignación de coordinador',
            'DIRECTOR_REMOVE_COORDINATOR'     => 'Eliminación de coordinador en carrera',
            'DIRECTOR_DEACTIVATE_COORDINATOR' => 'Desactivación de coordinador',
            'DIRECTOR_ACTIVATE_COORDINATOR'   => 'Activación de coordinador',
            'DIRECTOR_REGISTER_CAREER'        => 'Registro de carrera',
        ];

        $actionFilter = trim((string)$request->query('action', ''));
        $search = trim((string)$request->query('search', ''));
        $page = max(1, (int)$request->query('page', 1));
        $perPage = min(50, max(5, (int)$request->query('per_page', 10)));

        $query = DB::table('audit_log as al')
            ->leftJoin('user_account as ua', 'ua.id', '=', 'al.user_id')
            ->leftJoin('profile as p', 'p.id', '=', 'ua.profile_id')
            ->select([
                'al.id',
                'al.user_id',
                'al.action',
                'al.detail',
                'al.ip_address',
                'al.created_at',
                'ua.username',
                'ua.email',
                'p.first_name',
                'p.last_name',
                'p.id_type',
                'p.id_number',
            ])
            ->orderByDesc('al.created_at')
            ->orderByDesc('al.id');

        if ($actionFilter !== '' && strtoupper($actionFilter) !== 'ALL') {
            $query->where('al.action',$actionFilter);
        }

        if ($search !== '') {
            $searchLower = mb_strtolower($search);
            $matchingActions = collect($actionLabels)
                ->filter(fn ($label) => str_contains(mb_strtolower($label),$searchLower))
                ->keys()
                ->all();

            $like = '\%' .$search . '%';
            $query->where(function ($q) use ($like,$matchingActions) {
                $q->where('al.action', 'like',$like)
                    ->orWhere('al.detail', 'like', $like)
                    ->orWhere('al.ip_address', 'like', $like)
                    ->orWhere('ua.username', 'like', $like)
                    ->orWhere('ua.email', 'like', $like)
                    ->orWhere('p.first_name', 'like', $like)
                    ->orWhere('p.last_name', 'like', $like)
                    ->orWhere('p.id_number', 'like', $like);

                if (! empty($matchingActions)) {
                    $q->orWhereIn('al.action',$matchingActions);
                }
            });
        }

        $total = (clone$query)->count('al.id');
        $lastPage = max(1, (int) ceil($total / $perPage));$safePage = min($page,$lastPage);

        $rows =$query
            ->forPage($safePage,$perPage)
            ->get();

        $logs = $rows->map(function ($row) use ($actionLabels) {$fullName = trim(((string) ($row->first_name ?? '')) . ' ' . ((string) ($row->last_name ?? '')));
            $actor =$fullName !== ''
                ? $fullName
                : ((string) ($row->username ?? ($row->user_id ? "Usuario #{$row->user_id}" : 'Sistema')));

            $cedula =$row->id_number
                ? ((string) ($row->id_type ?? 'V')) . '-' . (string) $row->id_number
                : null;

            $actionKey = (string)$row->action;
            $actionLabel =$actionLabels[$actionKey] ?? str_replace(['_', '.'], ' ', $actionKey);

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
        })->values()->all();

        $rawActions = DB::table('audit_log')
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action')
            ->values()
            ->all();

        $actions = collect($rawActions)->map(fn ($act) => [
            'value' => (string) $act,
            'label' => $actionLabels[(string) $act] ?? str_replace(['_', '.'], ' ', (string) $act),
        ])->values()->all();

        return response()->json([
            'logs'       => $logs,
            'actions'    => $actions,
            'pagination' => [
                'total'     => $total,
                'page'      => $safePage,
                'per_page'  => $perPage,
                'last_page' => $lastPage,
            ],
        ]);
    }

    public function storeCoordinator(StoreCoordinatorRequest $request): JsonResponse
    {
        $user =$request->user();
        abort_if(
            $user === null || ! $this->dashboardService->hasAuthorizedDirectorRole((int)$user->id),
            403,
            AuthMessages::unauthorizedDashboard()
        );

        $result =$this->dashboardService->registerCoordinator(
            (int) $user->id,$request->validated(),
            (string) $request->ip()
        );

        return response()->json($result,$result['ok'] ? 201 : 422);
    }

    public function deactivateCoordinator(Request $request, int$id): JsonResponse
    {
        $user =$request->user();
        abort_if(
            $user === null || ! $this->dashboardService->hasAuthorizedDirectorRole((int)$user->id),
            403,
            AuthMessages::unauthorizedDashboard()
        );

        $result =$this->dashboardService->deactivateCoordinator(
            (int) $user->id,$id,
            (string) $request->ip()
        );

        return response()->json($result,$result['ok'] ? 200 : 422);
    }

    public function activateCoordinator(Request $request, int$id): JsonResponse
    {
        $user =$request->user();
        abort_if(
            $user === null || ! $this->dashboardService->hasAuthorizedDirectorRole((int)$user->id),
            403,
            AuthMessages::unauthorizedDashboard()
        );

        $result =$this->dashboardService->activateCoordinator(
            (int) $user->id,$id,
            (string) $request->ip()
        );

        return response()->json($result,$result['ok'] ? 200 : 422);
    }

    public function assignCoordinatorApi(AssignCoordinatorRequest $request): JsonResponse
    {
        $user =$request->user();
        abort_if(
            $user === null || ! $this->dashboardService->hasAuthorizedDirectorRole((int)$user->id),
            403,
            AuthMessages::unauthorizedDashboard()
        );

        $validated = $request->validated();$coordinatorId = isset($validated['coordinator_id']) &&$validated['coordinator_id'] !== null
            ? (int) $validated['coordinator_id']
            : null;

        $result =$this->dashboardService->assignCoordinator(
            (int) $user->id,
            (int) $validated['career_id'],$coordinatorId,
            (string) $request->ip()
        );

        return response()->json($result,$result['ok'] ? 200 : 422);
    }

    public function storeCareer(StoreCareerRequest $request): JsonResponse
    {
        $user =$request->user();
        abort_if(
            $user === null || ! $this->dashboardService->hasAuthorizedDirectorRole((int)$user->id),
            403,
            AuthMessages::unauthorizedDashboard()
        );

        $result =$this->dashboardService->registerCareer(
            (int) $user->id,$request->validated(),
            (string) $request->ip()
        );

        return response()->json($result,$result['ok'] ? 201 : 422);
    }
}