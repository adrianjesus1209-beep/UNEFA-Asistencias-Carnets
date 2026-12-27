<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class StoreAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'section_id'          => ['required', 'integer'],
            'student_id'          => ['nullable', 'integer'],
            'qr_code'             => ['nullable', 'string', 'max:500'],
            'attendance_status'   => ['required', 'in:Present,Late,Absent,Excused'],
            'registration_method' => ['required', 'in:QR,Manual'],
            'observation'         => ['nullable', 'string', 'max:255'],
            'session_id'          => ['nullable', 'integer'],
            'session_date'        => ['nullable', 'date_format:Y-m-d'],
            'day_of_week'         => ['nullable', 'string', 'max:20'],
            'week_number'         => ['nullable', 'integer', 'min:1', 'max:52'],
        ];
    }

    public function messages(): array
    {
        return [
            'section_id.required'          => 'Debe indicar la sección.',
            'attendance_status.required'   => 'Debe indicar el estado de asistencia.',
            'attendance_status.in'         => 'El estado de asistencia no es válido.',
            'registration_method.required' => 'Debe indicar el método de registro.',
            'registration_method.in'       => 'El método de registro debe ser QR o Manual.',
            'session_date.date_format'     => 'La fecha de la sesión debe tener formato YYYY-MM-DD.',
            'week_number.min'              => 'El número de semana debe ser al menos 1.',
            'week_number.max'              => 'El número de semana no puede superar 52.',
        ];
    }
}