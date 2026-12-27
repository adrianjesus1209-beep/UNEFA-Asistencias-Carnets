<?php

namespace App\Http\Requests\Coordinator;

use Illuminate\Foundation\Http\FormRequest;

class StoreTeacherRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        return [
            'career_id' => ['nullable', 'integer', 'min:1'],
            'full_name' => ['required', 'string', 'max:160'],
            'cedula'    => ['required', 'string', 'max:20'],
            'email'     => ['required', 'email', 'max:150'],
            'password'  => ['required', 'string', 'min:8', 'max:100'],
        ];
    }
}