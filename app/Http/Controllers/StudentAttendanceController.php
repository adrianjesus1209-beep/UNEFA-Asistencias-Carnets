<?php

namespace App\Http\Controllers;

use App\Services\Student\StudentDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentAttendanceController extends Controller
{
    public function __construct(
        private readonly StudentDashboardService $studentDashboardService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $data = $this->studentDashboardService->getAttendanceOverview((int) $request->user()->id);

        return response()->json($data);
    }
}