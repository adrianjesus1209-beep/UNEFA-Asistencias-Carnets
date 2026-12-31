<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class StoreEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'section_ids'   => ['required', 'array', 'min:1'],
            'section_ids.*' => ['integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'section_ids.required'   => 'Debe seleccionar al menos una sección para inscribir.',
            'section_ids.array'      => 'Las secciones deben enviarse como una lista.',
            'section_ids.min'        => 'Debe seleccionar al menos una sección para inscribir.',
            'section_ids.*.integer'  => 'Cada sección debe ser un número entero.',
            'section_ids.*.min'      => 'El identificador de sección no es válido.',
        ];
    }
}