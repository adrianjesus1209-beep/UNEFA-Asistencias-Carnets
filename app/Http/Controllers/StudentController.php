<?php

namespace App\Http\Controllers;

use App\Http\Requests\Student\StoreCarnetPhotoRequest;
use App\Http\Requests\Student\StoreJustificationRequest;
use App\Http\Requests\Student\StudentDashboardRequest;
use App\Services\Student\StudentDashboardService;
use App\Support\AuthMessages;
use App\Support\StudentMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(
        private readonly StudentDashboardService $studentService,
        private readonly StudentEnrollmentController $enrollmentController,
    ) {}

    public function index(StudentDashboardRequest $request): View
    {
        $studentId = $this->studentService->resolveAuthenticatedStudentId($request);
        abort_if($studentId === null, 403, AuthMessages::unauthorizedModule());

        $dashboardData = $this->studentService->getDashboardData(
            $studentId,
            $request->validated()
        );

        return view('dashboard.student', $dashboardData);
    }

    public function storeJustification(StoreJustificationRequest $request): RedirectResponse
    {
        $studentId = $this->studentService->resolveAuthenticatedStudentId($request);
        abort_if($studentId === null, 403, AuthMessages::unauthorizedModule());

        $this->studentService->storeJustification(
            $studentId,
            $request->validated(),
            $request->file('document')
        );

        return redirect()
            ->route('dashboard.estudiante')
            ->with('student_status', StudentMessages::justificationStored());
    }

    public function storeCarnetPhoto(StoreCarnetPhotoRequest $request): JsonResponse|RedirectResponse
    {
        $studentId = $this->studentService->resolveAuthenticatedStudentId($request);
        abort_if($studentId === null, 401, AuthMessages::unauthenticated());
        abort_if(
            ! $this->studentService->hasActiveStudentRole($studentId),
            403,
            AuthMessages::unauthorizedModule()
        );

        $rotation = (int) ($request->validated()['rotation'] ?? 0);
        $photoResult = $this->studentService->storeCarnetPhoto(
            $studentId,
            $request->file('photo'),
            $rotation
        );

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message'         => StudentMessages::carnetPhotoSaved(),
                'profile_picture' => $photoResult['path'],
                'photo_url'       => $photoResult['url'],
                'rotation'        => $rotation,
            ], 200);
        }

        return redirect()
            ->route('dashboard.estudiante')
            ->with('student_status', StudentMessages::carnetPhotoSavedWeb());
    }

    /**
     * Resumen de asistencias del estudiante autenticado (JSON para API móvil).
     */
    public function attendancesApi(Request $request): JsonResponse
    {
        $studentId = $this->studentService->resolveAuthenticatedStudentId($request);
        if ($studentId === null) {
            return response()->json([
                'ok'      => false,
                'message' => AuthMessages::unauthenticated(),
            ], 401);
        }

        $overview = $this->studentService->getAttendanceOverview($studentId);

        return response()->json([
            'ok'          => true,
            'summary'     => $overview['summary'],
            'enrollments' => $overview['enrollments'],
        ]);
    }

    /**
     * Historial de asistencia del estudiante autenticado para una sección específica.
     */
    public function sectionAttendanceApi(Request $request, int $sectionId): JsonResponse
    {
        $studentId = $this->studentService->resolveAuthenticatedStudentId($request);
        if ($studentId === null) {
            return response()->json([
                'ok'      => false,
                'message' => AuthMessages::unauthenticated(),
            ], 401);
        }

        $history = $this->studentService->getSubjectAttendanceHistory($studentId, $sectionId);

        return response()
            ->json([
                'ok'      => true,
                'history' => $history,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function enrollmentOfferApi(Request $request): JsonResponse
    {
        return $this->enrollmentController->offer($request);
    }

    public function storeEnrollmentApi(Request $request): JsonResponse
    {
        return $this->enrollmentController->store($request);
    }
}