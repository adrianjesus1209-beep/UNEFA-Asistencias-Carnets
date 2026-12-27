<?php

namespace App\Http\Requests\Coordinator;

use Illuminate\Foundation\Http\FormRequest;

class ScheduleAvailabilityRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        return [
            'career_id'    => ['nullable', 'integer', 'min:1'],
            'semester'     => ['nullable', 'integer', 'min:1', 'max:8'],
            'subject_id'   => ['nullable', 'integer', 'min:1'],
            'section_id'   => ['nullable', 'integer', 'min:1'],
            'section_name' => ['nullable', 'string', 'max:30'],
            'day_of_week'  => ['required', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday'],
            'teacher_id'   => ['nullable', 'integer', 'min:1'],
            'classroom'    => ['nullable', 'string', 'max:50'],
            'slot_minutes' => ['nullable', 'integer', 'min:30', 'max:180'],
        ];
    }
}