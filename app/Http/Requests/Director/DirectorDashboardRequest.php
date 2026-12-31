<?php

namespace App\Http\Requests\Director;

use App\Services\Director\DirectorDashboardService;
use App\Support\Sanitizer;
use Illuminate\Foundation\Http\FormRequest;

class DirectorDashboardRequest extends FormRequest
{
    public const REGEX_CEDULA = '/^[0-9]+$/';
    public const REGEX_SOLO_LETRAS = '/^[\p{L}\s]+$/u';
    public const REGEX_CLAVE = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[#$\/&+\/])[A-Za-z\d#$\/&+\/]{8,16}$/';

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
        $periodId = $this->input('period_id');
        $careerId = $this->input('career_id');
        $cedula = $this->input('cedula');
        $firstName = $this->input('first_name');
        $lastName = $this->input('last_name');
        $email = $this->input('email');

        $cleanPeriodId = ($periodId !== null && $periodId !== '')
            ? preg_replace('/\D+/', '', (string) $periodId)
            : null;

        $cleanCareerId = ($careerId !== null && $careerId !== '')
            ? preg_replace('/\D+/', '', (string) $careerId)
            : null;

        $this->merge([
            'period_id'  => ($cleanPeriodId !== null && $cleanPeriodId !== '') ? $cleanPeriodId : null,
            'career_id'  => ($cleanCareerId !== null && $cleanCareerId !== '') ? $cleanCareerId : null,
            'cedula'     => ($cedula !== null && trim((string) $cedula) !== '') ? preg_replace('/\D+/', '', (string) $cedula) : null,
            'first_name' => ($firstName !== null && trim((string) $firstName) !== '') ? Sanitizer::clean((string) $firstName) : null,
            'last_name'  => ($lastName !== null && trim((string) $lastName) !== '') ? Sanitizer::clean((string) $lastName) : null,
            'email'      => ($email !== null && trim((string) $email) !== '') ? strtolower((string) Sanitizer::clean((string) $email)) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'period_id'  => ['nullable', 'integer', 'min:1'],
            'career_id'  => ['nullable', 'integer', 'min:1'],
            'cedula'     => ['nullable', 'string', 'regex:' . self::REGEX_CEDULA],
            'first_name' => ['nullable', 'string', 'max:50', 'regex:' . self::REGEX_SOLO_LETRAS],
            'last_name'  => ['nullable', 'string', 'max:50', 'regex:' . self::REGEX_SOLO_LETRAS],
            'email'      => ['nullable', 'string', 'max:100', 'email:rfc'],
            'password'   => ['nullable', 'string', 'min:8', 'max:16', 'regex:' . self::REGEX_CLAVE],
        ];
    }

    public function messages(): array
    {
        return [
            'period_id.integer'  => 'El período académico seleccionado no es válido.',
            'period_id.min'      => 'El período académico seleccionado no es válido.',
            'career_id.integer'  => 'La carrera seleccionada no es válida.',
            'career_id.min'      => 'La carrera seleccionada no es válida.',
            'cedula.regex'       => 'La cédula solo debe contener números.',
            'first_name.regex'   => 'Los nombres solo deben contener letras.',
            'last_name.regex'    => 'Los apellidos solo deben contener letras.',
            'email.email'        => 'Debe ingresar un correo electrónico válido.',
            'password.min'       => 'La contraseña debe tener entre 8 y 16 caracteres.',
            'password.max'       => 'La contraseña debe tener entre 8 y 16 caracteres.',
            'password.regex'     => 'La contraseña debe incluir al menos 1 mayúscula, 1 minúscula, 1 número y 1 carácter especial de #$/&+/.',
        ];
    }
}