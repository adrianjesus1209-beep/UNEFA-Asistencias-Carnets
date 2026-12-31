<?php

namespace App\Http\Requests\Director;

use App\Services\Director\DirectorDashboardService;
use App\Support\Sanitizer;
use Illuminate\Foundation\Http\FormRequest;

class StoreCareerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $service = app(DirectorDashboardService::class);
        $userId = $service->resolveAuthenticatedUserId($this);

        if ($userId === null) {
            return false;
        }

        return $service->hasAuthorizedDirectorRole($userId);
    }

    protected function prepareForValidation(): void
    {
        $raw = $this->getContent();
        if ((! $this->all() || count($this->all()) === 0) && is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $this->merge($decoded);
            }
        }

        $careerCode = $this->input('career_code');
        $careerName = $this->input('career_name');
        $coordinatorId = $this->input('coordinator_id');

        $cleanCoordId = ($coordinatorId !== null && $coordinatorId !== '')
            ? (int) preg_replace('/\D+/', '', (string) $coordinatorId)
            : null;

        $this->merge([
            'career_code'    => ($careerCode !== null && trim((string) $careerCode) !== '')
                ? strtoupper((string) Sanitizer::clean((string) $careerCode))
                : null,
            'career_name'    => ($careerName !== null && trim((string) $careerName) !== '')
                ? Sanitizer::clean((string) $careerName)
                : null,
            'coordinator_id' => ($cleanCoordId !== null && $cleanCoordId > 0) ? $cleanCoordId : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'career_code'    => ['required', 'string', 'max:20'],
            'career_name'    => ['required', 'string', 'max:120'],
            'coordinator_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'career_code.required'   => 'El código de la carrera es obligatorio.',
            'career_code.max'        => 'El código de la carrera no debe superar los 20 caracteres.',
            'career_name.required'   => 'El nombre de la carrera es obligatorio.',
            'career_name.max'        => 'El nombre de la carrera no debe superar los 120 caracteres.',
            'coordinator_id.integer' => 'El coordinador seleccionado no es válido.',
            'coordinator_id.min'     => 'El coordinador seleccionado no es válido.',
        ];
    }
}