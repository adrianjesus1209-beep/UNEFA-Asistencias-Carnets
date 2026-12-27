<?php

namespace App\Http\Controllers;

use App\Http\Requests\Teacher\CloseSessionRequest;
use App\Http\Requests\Teacher\StoreAttendanceRequest;
use App\Http\Requests\Teacher\StoreProfilePhotoRequest;
use App\Http\Requests\Teacher\StoreSessionRequest;
use App\Http\Requests\Teacher\TeacherDashboardRequest;
use App\Services\Teacher\TeacherService;
use App\Support\AuthMessages;
use App\Support\TeacherMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function __construct(
        private readonly TeacherService $teacherService,
    ) {}

    public function index(TeacherDashboardRequest $request): View
    {
        $user = $request->user();
        abort_if($user === null, 403, AuthMessages::unauthenticated());

        try {
            $data = $this->teacherService->getDashboardData(
                (int) $user->id,
                (string) $request->ip()
            );
        } catch (ValidationException $e) {
            abort(403, collect($e->errors())->flatten()->first() ?? AuthMessages::noActivePeriod());
        }

        return view('dashboard.teacher', $data);
    }

    public function storeProfilePhoto(StoreProfilePhotoRequest $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['message' => AuthMessages::unauthenticated()], 401);
        }

        try {
            $result = $this->teacherService->storeProfilePhoto(
                (int) $user->id,
                $request->file('photo'),
                (string) $request->ip()
            );
        } catch (ValidationException $e) {
            return $this->handleValidationException($e);
        }

        return response()->json([
            'ok'         => true,
            'message'    => TeacherMessages::profilePhotoUpdated(),
            'photo_path' => $result['photo_path'],
            'photo_url'  => $result['photo_url'],
        ]);
    }

    public function storeSessionApi(StoreSessionRequest $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['message' => AuthMessages::unauthenticated()], 401);
        }

        $data = $request->validated();

        try {
            $session = $this->teacherService->storeOrUpdateSession(
                (int) $user->id,
                (int) $data['section_id'],
                (string) $data['session_date'],
                isset($data['week_number']) ? (int) $data['week_number'] : null
            );
        } catch (ValidationException $e) {
            return $this->handleValidationException($e);
        }

        return response()->json([
            'ok'           => true,
            'session_id'   => $session['id'],
            'session_date' => $session['session_date'],
            'week_number'  => $session['week_number'],
            'message'      => TeacherMessages::sessionReady(),
        ]);
    }

    public function closeSessionApi(CloseSessionRequest $request, int $sessionId): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['message' => AuthMessages::unauthenticated()], 401);
        }

        $observation = $request->validated()['observation'] ?? null;

        try {
            $result = $this->teacherService->closeSession(
                (int) $user->id,
                $sessionId,
                $observation,
                (string) $request->ip()
            );
        } catch (ValidationException $e) {
            return $this->handleValidationException($e);
        }

        return response()->json([
            'ok'           => true,
            'session_id'   => $result['session_id'],
            'section_id'   => $result['section_id'],
            'session_date' => $result['session_date'],
            'status'       => $result['status'],
            'message'      => TeacherMessages::sessionClosedSuccess(),
        ]);
    }

    public function coursesApi(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['message' => AuthMessages::unauthenticated()], 401);
        }

        $result = $this->teacherService->getCoursesForTeacher((int) $user->id);

        return response()->json([
            'courses'        => $result['courses'],
            'total_sessions' => $result['total_sessions'],
        ]);
    }

    public function storeAttendanceApi(StoreAttendanceRequest $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['message' => AuthMessages::unauthenticated()], 401);
        }

        try {
            $result = $this->teacherService->storeAttendance(
                (int) $user->id,
                $request->validated(),
                (string) $request->ip()
            );
        } catch (ValidationException $e) {
            return $this->handleValidationException($e);
        }

        return response()->json([
            'ok'                  => true,
            'session_id'          => $result['session_id'],
            'session_date'        => $result['session_date'],
            'day_of_week'         => $result['day_of_week'],
            'week_number'         => $result['week_number'],
            'student_id'          => $result['student_id'],
            'status'              => $result['status'],
            'registration_method' => $result['registration_method'],
            'observation'         => $result['observation'],
            'recorded_at'         => $result['recorded_at'],
            'message'             => TeacherMessages::attendanceSaved(),
        ]);
    }

    private function handleValidationException(ValidationException $e): JsonResponse
    {
        $firstError = collect($e->errors())->flatten()->first()
            ?? 'No se pudo completar la operación.';

        return response()->json([
            'ok'      => false,
            'message' => $firstError,
            'errors'  => $e->errors(),
        ], 422);
    }
}