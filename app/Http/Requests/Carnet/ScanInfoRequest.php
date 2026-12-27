<?php

namespace App\Http\Requests\Carnet;

use Illuminate\Foundation\Http\FormRequest;

class ScanInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'qr_token' => ['required', 'string', 'max:500'],
            'role'     => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'qr_token.required' => 'El qr_token es obligatorio.',
            'qr_token.string'   => 'El qr_token debe ser texto.',
            'qr_token.max'      => 'El qr_token no puede superar los 500 caracteres.',
            'role.string'       => 'El role debe ser texto.',
            'role.max'          => 'El role no puede superar los 50 caracteres.',
        ];
    }
}