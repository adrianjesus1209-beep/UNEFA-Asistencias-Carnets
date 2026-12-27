<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SectionScheduleRequest extends FormRequest
{
    public const ALLOWED_DAYS = [
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday',
    ];

    public const SPANISH_TO_ENGLISH_DAYS = [
        'lunes' => 'Monday',
        'martes' => 'Tuesday',
        'miercoles' => 'Wednesday',
        'miércoles' => 'Wednesday',
        'jueves' => 'Thursday',
        'viernes' => 'Friday',
        'sabado' => 'Saturday',
        'sábado' => 'Saturday',
    ];

    protected function prepareForValidation(): void
    {
        if ($this->has('day_of_week') && is_string($this->input('day_of_week'))) {
            $normalized = mb_strtolower(trim($this->input('day_of_week')));
            if (isset(self::SPANISH_TO_ENGLISH_DAYS[$normalized])) {
                $this->merge(['day_of_week' => self::SPANISH_TO_ENGLISH_DAYS[$normalized]]);
            }
        }

        if ($this->has('schedules') && is_array($this->input('schedules'))) {
            $schedules = $this->input('schedules');
            foreach ($schedules as $index => $item) {
                if (isset($item['day_of_week']) && is_string($item['day_of_week'])) {
                    $normalized = mb_strtolower(trim($item['day_of_week']));
                    if (isset(self::SPANISH_TO_ENGLISH_DAYS[$normalized])) {
                        $schedules[$index]['day_of_week'] = self::SPANISH_TO_ENGLISH_DAYS[$normalized];
                    }
                }
            }
            $this->merge(['schedules' => $schedules]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subject_id' => ['required', 'integer', 'exists:subject,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:user_account,id'],
            'period_id' => ['required', 'integer', 'exists:academic_period,id'],
            'section_name' => ['required', 'string', 'max:30'],
            'day_of_week' => ['required', 'string', Rule::in(self::ALLOWED_DAYS)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:60'],
            'classroom' => ['required', 'string', 'max:50'],
            'schedules' => ['nullable', 'array', 'min:1'],
            'schedules.*.day_of_week' => ['required_with:schedules', 'string', Rule::in(self::ALLOWED_DAYS)],
            'schedules.*.start_time' => ['required_with:schedules', 'date_format:H:i'],
            'schedules.*.end_time' => ['required_with:schedules', 'date_format:H:i', 'after:schedules.*.start_time'],
            'schedules.*.classroom' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'day_of_week.in' => 'El día de la sección solo puede ser de lunes a sábado.',
            'schedules.*.day_of_week.in' => 'Los días del horario solo pueden ser de lunes a sábado.',
            'schedules.*.end_time.after' => 'La hora de fin debe ser mayor que la hora de inicio.',
        ];
    }
}