<?php

namespace App\Http\Requests\Coordinator;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSectionClassroomRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        return [
            'career_id' => ['nullable', 'integer', 'min:1'],
            'classroom' => ['required', 'string', 'max:50'],
        ];
    }
}