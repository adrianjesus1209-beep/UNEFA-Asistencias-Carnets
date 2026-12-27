<?php

namespace App\Http\Requests\Coordinator;

use Illuminate\Foundation\Http\FormRequest;

class ScanProfessorQrRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        return [
            'career_id'           => ['nullable', 'integer', 'min:1'],
            'qr_code'             => ['required', 'string', 'max:255'],
            'section_id'          => ['nullable', 'integer', 'min:1'],
            'status'              => ['nullable', 'in:Present,Absent,Late,Excused'],
            'observation'         => ['nullable', 'string', 'max:255'],
            'registration_method' => ['nullable', 'in:QR,Manual'],
        ];
    }
}