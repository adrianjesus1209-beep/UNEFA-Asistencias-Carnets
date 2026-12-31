<?php

namespace App\Http\Requests\Coordinator;

use App\Http\Controllers\CoordinatorController;
use Illuminate\Foundation\Http\FormRequest;

class StoreSubjectRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        return [
            'career_id'    => ['nullable', 'integer', 'min:1'],
            'name'         => ['required', 'string', 'max:140'],
            'code'         => ['nullable', 'string', 'max:40'],
            'semester'     => ['required', 'integer', 'min:1', 'max:' . CoordinatorController::MAX_ACADEMIC_SEMESTER],
            'credit_units' => ['nullable', 'integer', 'min:1', 'max:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'semester.max' => 'Solo existen semestres del 1 al 8 para materias; el 9.º semestre es de Pasantías.',
        ];
    }
}