<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class TeacherDashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        // 1) Si hay active_role en sesión y es de docente → pasa
        $activeRole = $this->session()->get('active_role');
        if ($activeRole !== null) {
            $normalized = strtolower(trim((string) $activeRole));
            if (in_array($normalized, ['teacher', 'professor', 'profesor', 'docente'], true)) {
                return true;
            }
        }

        // 2) Fallback: si tiene Teacher activo en BD (aunque el primaryRole sea otro) → pasa
        return $user->roles()
            ->wherePivot('is_active', 1)
            ->whereIn('role_name', ['Teacher', 'Professor', 'Profesor', 'Docente'])
            ->exists();
    }

    public function rules(): array
    {
        return [
            'period_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'period_id.integer' => 'El período académico seleccionado no es válido.',
            'period_id.min'     => 'El período académico seleccionado no es válido.',
        ];
    }
}