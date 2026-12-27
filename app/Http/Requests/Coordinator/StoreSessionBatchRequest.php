<?php

namespace App\Http\Requests\Coordinator;

use App\Http\Controllers\CoordinatorController;
use Illuminate\Foundation\Http\FormRequest;

class StoreSessionBatchRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        return [
            'career_id'    => ['nullable', 'integer', 'min:1'],
            'semester'     => ['required', 'integer', 'min:1', 'max:' . CoordinatorController::MAX_ACADEMIC_SEMESTER],
            'section_name' => ['required', 'string', 'max:30'],
            'classroom'    => ['nullable', 'string', 'max:50'],
            'subjects'     => ['required', 'array', 'min:1'],
            'subjects.*.subject_id'   => ['required', 'integer', 'min:1'],
            'subjects.*.teacher_id'   => ['nullable', 'integer', 'min:1'],
            'subjects.*.schedule_slots' => ['required', 'array', 'min:1'],
            'subjects.*.schedule_slots.*.day_of_week' => ['required', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday'],
            'subjects.*.schedule_slots.*.start_time'  => ['required', 'string'],
            'subjects.*.schedule_slots.*.end_time'    => ['required', 'string'],
            'subjects.*.schedule_slots.*.classroom'   => ['nullable', 'string', 'max:50'],
        ];
    }
}