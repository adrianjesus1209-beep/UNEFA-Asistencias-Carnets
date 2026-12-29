<?php

namespace App\Http\Requests;

use App\Services\Student\StudentInputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'confirmed',
                'min:8',
                'max:16',
                'regex:' . StudentInputSanitizer::REGEX_PASSWORD,
                'different:current_password',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Debe ingresar su contraseña actual.',
            'password.required'         => 'Debe ingresar la nueva contraseña.',
            'password.confirmed'        => 'La confirmación de contraseña no coincide.',
            'password.min'              => 'La contraseña debe tener mínimo 8 caracteres.',
            'password.max'              => 'La contraseña debe tener máximo 16 caracteres.',
            'password.regex'            => 'La contraseña debe incluir al menos 1 mayúscula, 1 minúscula, 1 número y 1 carácter especial de #$/&+/.',
            'password.different'        => 'La nueva contraseña debe ser diferente a la contraseña actual.',
        ];
    }
}