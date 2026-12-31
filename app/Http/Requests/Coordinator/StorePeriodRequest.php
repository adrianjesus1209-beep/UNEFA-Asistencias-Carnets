<?php

namespace App\Http\Requests\Coordinator;

use Illuminate\Foundation\Http\FormRequest;

class StorePeriodRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    protected function prepareForValidation(): void
    {
        if (!$this->filled('name')) {
            $fallback = $this->input('period_name') ?? $this->input('code');
            if (is_string($fallback) && trim($fallback) !== '') {
                $this->merge(['name' => trim($fallback)]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'career_id'  => ['nullable', 'integer', 'min:1'],
            'name'       => ['required', 'string', 'max:100'],
            'code'       => ['nullable', 'string', 'max:30'],
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }
}