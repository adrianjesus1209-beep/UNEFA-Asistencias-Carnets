<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class StoreSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'section_id'   => ['required', 'integer'],
            'session_date' => ['required', 'date_format:Y-m-d'],
            'week_number'  => ['nullable', 'integer', 'min:1', 'max:52'],
        ];
    }

    public function messages(): array
    {
        return [
            'section_id.required'      => 'Debe indicar la sección.',
            'section_id.integer'       => 'La sección debe ser un número entero.',
            'session_date.required'    => 'Debe indicar la fecha de la sesión.',
            'session_date.date_format' => 'La fecha de la sesión debe tener formato YYYY-MM-DD.',
            'week_number.integer'      => 'El número de semana debe ser un entero.',
            'week_number.min'          => 'El número de semana debe ser al menos 1.',
            'week_number.max'          => 'El número de semana no puede superar 52.',
        ];
    }
}