<?php

namespace App\Http\Requests\Coordinator;

use Illuminate\Foundation\Http\FormRequest;

class TeacherAttendancesRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        return [
            'career_id'  => ['nullable', 'integer', 'min:1'],
            'teacher_id' => ['nullable', 'integer', 'min:1'],
            'period_id'  => ['nullable', 'integer', 'min:1'],
            'date'       => ['nullable', 'date'],
        ];
    }
}