<?php

namespace App\Http\Controllers;

use App\Http\Requests\Student\StoreEnrollmentRequest;
use App\Services\Student\StudentEnrollmentService;
use App\Support\StudentMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentEnrollmentController extends Controller
{
    public function __construct(
        private readonly StudentEnrollmentService $enrollmentService,
    ) {}

    public function offer(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'ok'                     => false,
                'has_active_period'      => false,
                'period_available'       => false,
                'show_enrollment_module' => false,
                'can_enroll'             => false,
                'message'                => StudentMessages::notAuthenticated(),
                'semesters'              => [],
            ], 401);
        }

        $result = $this->enrollmentService->buildOffer((int) $user->id);

        return response()->json($result['body'], $result['status']);
    }

    public function store(StoreEnrollmentRequest $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'ok'      => false,
                'message' => StudentMessages::notAuthenticated(),
            ], 401);
        }

        $sectionIds = $request->validated()['section_ids'];

        $result = $this->enrollmentService->enroll((int) $user->id, $sectionIds);

        return response()->json($result['body'], $result['status']);
    }
}