<?php

namespace App\Http\Requests\Coordinator;

use Illuminate\Foundation\Http\FormRequest;

class AssignUserAsTeacherRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    protected function prepareForValidation(): void
    {
        
        if (!$this->filled('user_id') && $this->route('userId')) {
            $this->merge(['user_id' => (int) $this->route('userId')]);
        }
    }

    public function rules(): array
    {
        return [
            'career_id' => ['nullable', 'integer', 'min:1'],
            'user_id'   => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'El campo user_id es obligatorio.',
            'user_id.integer'  => 'El campo user_id debe ser un número entero.',
            'user_id.min'      => 'El campo user_id debe ser mayor a 0.',
        ];
    }
}