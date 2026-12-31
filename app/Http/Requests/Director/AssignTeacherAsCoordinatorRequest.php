<?php

namespace App\Http\Requests\Director;

use App\Services\Director\DirectorDashboardService;
use Illuminate\Foundation\Http\FormRequest;

class AssignTeacherAsCoordinatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $service = app(DirectorDashboardService::class);
        $userId = $service->resolveAuthenticatedUserId($this);
        return $userId !== null && $service->hasAuthorizedDirectorRole($userId);
    }

    public function rules(): array
    {
        return [
            'teacher_id' => ['required', 'integer', 'min:1'],
            'career_id'  => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'teacher_id.required' => 'Debe seleccionar un profesor.',
            'career_id.required'  => 'Debe seleccionar la carrera a coordinar.',
        ];
    }
}