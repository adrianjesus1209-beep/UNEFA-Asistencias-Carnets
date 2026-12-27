<?php

namespace App\Http\Requests\Coordinator;

use App\Http\Controllers\CoordinatorController;
use Illuminate\Foundation\Http\FormRequest;

class StoreSectionRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    protected function prepareForValidation(): void
    {
        $raw = $this->input('schedule_slots');
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $this->merge(['schedule_slots' => $decoded]);
            }
        }

        if (empty($this->input('schedule_slots'))) {
            $alt = $this->input('schedules');
            if (is_string($alt) && trim($alt) !== '') {
                $decoded = json_decode($alt, true);
                if (is_array($decoded)) {
                    $this->merge(['schedule_slots' => $decoded]);
                }
            } elseif (is_array($alt) && !empty($alt)) {
                $this->merge(['schedule_slots' => $alt]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'career_id'                    => ['nullable', 'integer', 'min:1'],
            'semester'                     => ['nullable', 'integer', 'min:1', 'max:' . CoordinatorController::MAX_ACADEMIC_SEMESTER],
            'subject_id'                   => ['required', 'integer', 'min:1'],
            'section_id'                   => ['nullable', 'integer', 'min:1'],
            'section_name'                 => ['required_without:section_id', 'nullable', 'string', 'max:30'],
            'teacher_id'                   => ['nullable', 'integer', 'min:1'],
            'day_of_week'                  => ['nullable', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday'],
            'start_time'                   => ['nullable', 'string', 'max:20'],
            'end_time'                     => ['nullable', 'string', 'max:20'],
            'tolerance_minutes'            => ['nullable', 'integer', 'min:0', 'max:60'],
            'classroom'                    => ['nullable', 'string', 'max:50'],
            'schedule_slots'               => ['nullable', 'array'],
            'schedule_slots.*.day_of_week' => ['required_with:schedule_slots', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday'],
            'schedule_slots.*.start_time'  => ['required_with:schedule_slots', 'string', 'max:20'],
            'schedule_slots.*.end_time'    => ['required_with:schedule_slots', 'string', 'max:20'],
            'schedule_slots.*.classroom'   => ['nullable', 'string', 'max:50'],
        ];
    }
}