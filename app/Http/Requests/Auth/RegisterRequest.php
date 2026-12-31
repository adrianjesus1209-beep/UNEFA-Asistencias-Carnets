<?php

namespace App\Http\Requests\Auth;

use App\Support\Sanitizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public const REGEX_CEDULA      = '/^[0-9]{7,9}$/';
    public const REGEX_SOLO_LETRAS = '/^[\pL\s]+$/u';
    public const REGEX_CLAVE       = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[#$\/&+\/]).{8,16}$/';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Devuelve el primer valor NO vacío entre las keys candidatas.
     * Resuelve el bug de input('a', input('b')) cuando 'a' existe pero es "".
     */
    private function firstFilled(array $keys): mixed
    {
        foreach ($keys as $key) {
            $value = $this->input($key);
            if ($value !== null && $value !== '' && $value !== []) {
                return $value;
            }
        }
        return null;
    }

    protected function prepareForValidation(): void
    {
        // Acepta tanto los nombres en inglés (registro.tsx) como en español
        $cedula       = $this->firstFilled(['identity_number', 'cedula', 'id_number']);
        $nacionalidad = $this->firstFilled(['nationality', 'nacionalidad', 'id_type']) ?? 'V';
        $nombres      = $this->firstFilled(['first_name', 'nombres', 'name']);
        $apellidos    = $this->firstFilled(['last_name', 'apellidos', 'surname']);
        $email        = $this->firstFilled(['email', 'correo']);
        $carrera      = $this->firstFilled(['career_id', 'carrera', 'career_name', 'career']);

        // Si la cédula viene con prefijo "V12345678" o "V-12345678", separarlo
        $cedulaStr = trim((string) $cedula);
        if ($cedulaStr !== '' && preg_match('/^([VE])[- ]?(\d+)$/i', $cedulaStr, $m)) {
            $nacionalidad = $m[1];
            $cedulaStr    = $m[2];
        }

        // Sanitizer::cedula puede devolver null → fallback a dígitos puros
        $cedulaSanitized = Sanitizer::cedula($cedulaStr)
            ?? preg_replace('/\D+/', '', $cedulaStr);

        $this->merge([
            'cedula'       => $cedulaSanitized,
            'nacionalidad' => strtoupper(trim((string) $nacionalidad)),
            'nombres'      => Sanitizer::letters((string) $nombres),
            'apellidos'    => Sanitizer::letters((string) $apellidos),
            'email'        => strtolower(trim((string) $email)),
            'carrera'      => Sanitizer::clean((string) $carrera),
        ]);
    }

    public function rules(): array
    {
        $nacionalidad = (string) $this->input('nacionalidad', 'V');

        return [
            'cedula'                => [
                'required',
                'regex:' . self::REGEX_CEDULA,
                Rule::unique('profile', 'id_number')
                    ->where(fn ($query) => $query->where('id_type', $nacionalidad)),
            ],
            'nacionalidad'          => ['required', 'in:V,E'],
            'nombres'               => ['required', 'string', 'max:100', 'regex:' . self::REGEX_SOLO_LETRAS],
            'apellidos'             => ['required', 'string', 'max:100', 'regex:' . self::REGEX_SOLO_LETRAS],
            'email'                 => ['required', 'email:rfc', 'max:100', 'unique:user_account,email'],
            'password'              => ['required', 'string', 'min:8', 'max:16', 'same:password_confirmation', 'regex:' . self::REGEX_CLAVE],
            'password_confirmation' => ['required'],
            'carrera'               => ['required'],
        ];
    }

    public function messages(): array
    {
        return [
            'cedula.required'                => 'Debe ingresar la cédula de identidad.',
            'cedula.regex'                   => 'La cédula debe contener solo números (7 a 9 dígitos).',
            'cedula.unique'                  => 'Esta cédula ya está registrada con esa nacionalidad en el sistema.',
            'nacionalidad.required'          => 'Debe seleccionar la nacionalidad.',
            'nacionalidad.in'                => 'La nacionalidad debe ser V o E.',
            'nombres.required'               => 'Debe ingresar los nombres completos.',
            'nombres.regex'                  => 'Los nombres deben contener solo letras.',
            'apellidos.required'             => 'Debe ingresar los apellidos completos.',
            'apellidos.regex'                => 'Los apellidos deben contener solo letras.',
            'email.required'                 => 'Debe ingresar el correo electrónico.',
            'email.email'                    => 'El correo electrónico debe tener un formato válido.',
            'email.unique'                   => 'Este correo ya está registrado en el sistema.',
            'password.required'              => 'Debe ingresar la contraseña.',
            'password.min'                   => 'La contraseña debe tener al menos 8 caracteres.',
            'password.max'                   => 'La contraseña no puede superar los 16 caracteres.',
            'password.same'                  => 'La confirmación de contraseña no coincide.',
            'password.regex'                 => 'La contraseña debe incluir al menos 1 mayúscula, 1 minúscula, 1 número y 1 carácter especial (#$/&+/).',
            'password_confirmation.required' => 'Debe confirmar la contraseña.',
            'carrera.required'               => 'Debe seleccionar una carrera.',
        ];
    }
}