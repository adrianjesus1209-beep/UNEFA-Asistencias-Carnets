<?php

namespace App\Http\Requests\Director;

use App\Services\Director\DirectorDashboardService;
use App\Support\Sanitizer;
use Illuminate\Foundation\Http\FormRequest;

class StoreCoordinatorRequest extends FormRequest
{
    public const REGEX_CEDULA = '/^[0-9]{6,20}$/';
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
        $raw = $this->getContent();
        if ((! $this->all() || count($this->all()) === 0) && is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $this->merge($decoded);
            }
        }

        $idType = $this->input('id_type');
        $idNumber = $this->input('id_number');
        $firstName = $this->input('first_name');
        $middleName = $this->input('middle_name');
        $lastName = $this->input('last_name');
        $secondLastName = $this->input('second_last_name');
        $email = $this->input('email');
        $careerId = $this->input('career_id');

        $cleanIdType = ($idType !== null && trim((string) $idType) !== '')
            ? strtoupper((string) Sanitizer::clean((string) $idType))
            : 'V';

        $cleanIdNumber = ($idNumber !== null && $idNumber !== '')
            ? preg_replace('/\D+/', '', (string) $idNumber)
            : null;

        $cleanCareerId = ($careerId !== null && $careerId !== '')
            ? (int) preg_replace('/\D+/', '', (string) $careerId)
            : null;

        $this->merge([
            'id_type'          => in_array($cleanIdType, ['V', 'E', 'P'], true) ? $cleanIdType : 'V',
            'id_number'        => ($cleanIdNumber !== null && $cleanIdNumber !== '') ? $cleanIdNumber : null,
            'first_name'       => ($firstName !== null && trim((string) $firstName) !== '') ? Sanitizer::clean((string) $firstName) : null,
            'middle_name'      => ($middleName !== null && trim((string) $middleName) !== '') ? Sanitizer::clean((string) $middleName) : null,
            'last_name'        => ($lastName !== null && trim((string) $lastName) !== '') ? Sanitizer::clean((string) $lastName) : null,
            'second_last_name' => ($secondLastName !== null && trim((string) $secondLastName) !== '') ? Sanitizer::clean((string) $secondLastName) : null,
            'email'            => ($email !== null && trim((string) $email) !== '') ? strtolower((string) Sanitizer::clean((string) $email)) : null,
            'career_id'        => ($cleanCareerId !== null && $cleanCareerId > 0) ? $cleanCareerId : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'id_type'          => ['nullable', 'string', 'in:V,E,P'],
            'id_number'        => ['required', 'string', 'regex:' . self::REGEX_CEDULA],
            'first_name'       => ['required', 'string', 'max:50', 'regex:' . self::REGEX_SOLO_LETRAS],
            'middle_name'      => ['nullable', 'string', 'max:50', 'regex:' . self::REGEX_SOLO_LETRAS],
            'last_name'        => ['required', 'string', 'max:50', 'regex:' . self::REGEX_SOLO_LETRAS],
            'second_last_name' => ['nullable', 'string', 'max:50', 'regex:' . self::REGEX_SOLO_LETRAS],
            'email'            => ['required', 'string', 'max:100', 'email:rfc'],
            'password'         => ['required', 'string', 'min:8', 'max:16', 'regex:' . self::REGEX_CLAVE],
            'career_id'        => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_number.required'     => 'El número de cédula es obligatorio.',
            'id_number.regex'        => 'La cédula solo debe contener números.',
            'first_name.required'    => 'El nombre es obligatorio.',
            'first_name.regex'       => 'Los nombres solo deben contener letras.',
            'middle_name.regex'      => 'El segundo nombre solo debe contener letras.',
            'last_name.required'     => 'El apellido es obligatorio.',
            'last_name.regex'        => 'Los apellidos solo deben contener letras.',
            'second_last_name.regex' => 'El segundo apellido solo debe contener letras.',
            'email.required'         => 'El correo electrónico es obligatorio.',
            'email.email'            => 'Debe ingresar un correo electrónico válido.',
            'password.required'      => 'La contraseña es obligatoria.',
            'password.min'           => 'La contraseña debe tener entre 8 y 16 caracteres.',
            'password.max'           => 'La contraseña debe tener entre 8 y 16 caracteres.',
            'password.regex'         => 'La contraseña debe incluir al menos 1 mayúscula, 1 minúscula, 1 número y 1 carácter especial de #$/&+/.',
            'career_id.integer'      => 'La carrera seleccionada no es válida.',
            'career_id.min'          => 'La carrera seleccionada no es válida.',
        ];
    }
}