<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RecoveryCheckCedulaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_type'   => ['nullable', 'string', 'in:V,E,v,e'],
            'id_number' => ['nullable', 'string', 'max:20'],
            'cedula'    => ['nullable', 'string', 'max:25'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_type.in'      => 'El tipo de cédula debe ser V o E.',
            'id_number.max'   => 'El número de cédula no puede superar los 20 caracteres.',
            'cedula.max'      => 'La cédula no puede superar los 25 caracteres.',
        ];
    }
}