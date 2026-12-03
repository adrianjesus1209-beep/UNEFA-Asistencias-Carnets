<?php

namespace App\Http\Controllers;

use App\Http\Requests\Student\StoreJustificationRequest;
use App\Http\Requests\Student\StudentDashboardRequest;
use App\Services\Student\StudentDashboardService;
use App\Support\AuthMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(
        private readonly StudentDashboardService $studentService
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
            ->with('student_status', $this->studentService->justificationStoredStatus());
    }

    public function storeCarnetPhoto(Request $request): JsonResponse|RedirectResponse
    {
        $studentId = $this->studentService->resolveAuthenticatedStudentId($request);
        abort_if($studentId === null, 401, AuthMessages::unauthenticated());
        abort_if(! $this->studentService->hasActiveStudentRole($studentId), 403, AuthMessages::unauthorizedModule());

        $validated = $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'rotation' => ['nullable', 'integer', 'in:0,90,180,270'],
        ], [
            'photo.required' => 'Debe seleccionar o capturar una fotografía para el carnet.',
            'photo.image' => 'El archivo seleccionado debe ser una imagen válida.',
            'photo.mimes' => 'Formatos permitidos: JPG, JPEG o PNG.',
            'photo.max' => 'La fotografía no puede superar los 5 MB.',
            'rotation.in' => 'El ángulo de rotación debe ser 0, 90, 180 o 270 grados.',
        ]);

        $rotation = (int) ($validated['rotation'] ?? 0);
        $photoResult = $this->studentService->storeCarnetPhoto(
            $studentId,
            $request->file('photo'),
            $rotation
        );

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Fotografía del carnet guardada correctamente.',
                'profile_picture' => $photoResult['path'],
                'photo_url' => $photoResult['url'],
                'rotation' => $rotation,
            ], 200);
        }

        return redirect()
            ->route('dashboard.estudiante')
            ->with('student_status', 'Fotografía del carnet actualizada correctamente.');
    }
}