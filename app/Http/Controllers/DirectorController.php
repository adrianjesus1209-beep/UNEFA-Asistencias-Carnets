<?php

namespace App\Http\Controllers;

use App\Http\Requests\Director\AssignCoordinatorRequest;
use App\Http\Requests\Director\AssignTeacherAsCoordinatorRequest;
use App\Http\Requests\Director\AuditLogsRequest;
use App\Http\Requests\Director\DirectorDashboardRequest;
use App\Http\Requests\Director\StoreCareerRequest;
use App\Http\Requests\Director\StoreCarnetPhotoRequest;
use App\Http\Requests\Director\StoreCoordinatorRequest;
use App\Services\Director\AuditLogService;
use App\Services\Director\DirectorDashboardService;
use App\Support\DirectorMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DirectorController extends Controller
{
    public function __construct(
        private readonly DirectorDashboardService $dashboardService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(DirectorDashboardRequest $request): View
    {
        $userId = $this->resolveAuthorizedDirector($request);
        $data = $this->dashboardService->getDashboardData($userId, $request->validated());

        return view('dashboard.director', $data);
    }

    public function assignCoordinator(AssignCoordinatorRequest $request): RedirectResponse
    {
        $userId = $this->resolveAuthorizedDirector($request);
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
        $userId = $this->resolveAuthorizedDirector($request);
        $validated = $request->validated();

        $data = $this->dashboardService->getDashboardData($userId, [
            'period_id'   => $validated['period_id'] ?? null,
            'active_only' => true,
        ]);

        return response()->json($this->dashboardService->normalizeDashboardData($data));
    }

    public function storeCarnetPhoto(StoreCarnetPhotoRequest $request): JsonResponse
    {
        $userId   = $this->resolveAuthorizedDirector($request);
        $validated = $request->validated();
        $rotation  = (int) ($validated['rotation'] ?? 0);

        $photoResult = $this->dashboardService->storeCarnetPhoto(
            $userId,
            $request->file('photo'),
            $rotation,
            (string) $request->ip()
        );

        return response()->json([
            'ok'              => true,
            'message'         => DirectorMessages::CARNET_PHOTO_UPDATED,
            'profile_picture' => $photoResult['path'],
            'foto'            => $photoResult['path'],
            'photo_url'       => $photoResult['url'],
            'rotation'        => $rotation,
        ], 200);
    }

    public function auditLogs(AuditLogsRequest $request): JsonResponse
    {
        $this->resolveAuthorizedDirector($request);
        $data = $this->auditLogService->paginate($request->validated());
        return response()->json($data);
    }

    public function storeCoordinator(StoreCoordinatorRequest $request): JsonResponse
    {
        $userId = $this->resolveAuthorizedDirector($request);

        $result = $this->dashboardService->registerCoordinator(
            $userId,
            $request->validated(),
            (string) $request->ip()
        );

        return $this->respondWithResult($result, 201);
    }

    public function deactivateCoordinator(Request $request, int $id): JsonResponse
    {
        $userId = $this->resolveAuthorizedDirector($request);

        $result = $this->dashboardService->deactivateCoordinator(
            $userId,
            $id,
            (string) $request->ip()
        );

        return $this->respondWithResult($result, 200);
    }

    public function activateCoordinator(Request $request, int $id): JsonResponse
    {
        $userId = $this->resolveAuthorizedDirector($request);

        $result = $this->dashboardService->activateCoordinator(
            $userId,
            $id,
            (string) $request->ip()
        );

        return $this->respondWithResult($result, 200);
    }

    public function assignCoordinatorApi(AssignCoordinatorRequest $request): JsonResponse
    {
        $userId    = $this->resolveAuthorizedDirector($request);
        $validated = $request->validated();

        $coordinatorId = isset($validated['coordinator_id']) && $validated['coordinator_id'] !== null
            ? (int) $validated['coordinator_id']
            : null;

        $result = $this->dashboardService->assignCoordinator(
            $userId,
            (int) $validated['career_id'],
            $coordinatorId,
            (string) $request->ip()
        );

        return $this->respondWithResult($result, 200);
    }

    public function assignTeacherAsCoordinatorApi(AssignTeacherAsCoordinatorRequest $request): JsonResponse
    {
        $userId    = $this->resolveAuthorizedDirector($request);
        $validated = $request->validated();

        $result = $this->dashboardService->assignTeacherAsCoordinator(
            $userId,
            (int) $validated['teacher_id'],
            (int) $validated['career_id'],
            (string) $request->ip()
        );

        return $this->respondWithResult($result, 200);
    }

    public function storeCareer(StoreCareerRequest $request): JsonResponse
    {
        $userId = $this->resolveAuthorizedDirector($request);

        $result = $this->dashboardService->registerCareer(
            $userId,
            $request->validated(),
            (string) $request->ip()
        );

        return $this->respondWithResult($result, 201);
    }

    /**
     * Resuelve y valida que el usuario autenticado sea un director autorizado.
     */
    private function resolveAuthorizedDirector(Request $request): int
    {
        $userId = $this->dashboardService->resolveAuthenticatedUserId($request);

        abort_if(
            $userId === null || ! $this->dashboardService->hasAuthorizedDirectorRole($userId),
            403,
            DirectorMessages::UNAUTHORIZED_DASHBOARD
        );

        return $userId;
    }

    /**
     * Respuesta estándar para operaciones del servicio (ok/error).
     */
    private function respondWithResult(array $result, int $successStatus): JsonResponse
    {
        $status = ($result['ok'] ?? false) ? $successStatus : 422;
        return response()->json($result, $status);
    }
}