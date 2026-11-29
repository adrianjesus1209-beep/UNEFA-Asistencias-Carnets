<?php

namespace App\Http\Requests\Teacher;

use App\DAO\Contracts\RoleDAOInterface;
use Illuminate\Foundation\Http\FormRequest;

class TeacherDashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $roleDAO = app(RoleDAOInterface::class);
        $primaryRole = $roleDAO->primaryRoleName((int) $user->id);

        return $primaryRole === 'Teacher';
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