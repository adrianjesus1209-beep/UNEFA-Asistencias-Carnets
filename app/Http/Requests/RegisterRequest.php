<?php

namespace App\Http\Requests;

use App\Support\Sanitizer;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public const REGEX_CEDULA = '/^[0-9]{7,9}$/';
    public const REGEX_SOLO_LETRAS = '/^[\pL\s]+$/u';
    public const REGEX_CLAVE = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[#$\/&+\/]).{8,16}$/';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cedula'       => Sanitizer::cedula((string) $this->input('cedula')),
            'nacionalidad' => strtoupper(trim((string) $this->input('nacionalidad', 'V'))),
            'telefono'     => preg_replace('/[^0-9]/', '', (string) $this->input('telefono')),
            'nombres'      => Sanitizer::letters((string) $this->input('nombres')),
            'apellidos'    => Sanitizer::letters((string) $this->input('apellidos')),
            'email'        => strtolower(trim((string) $this->input('email'))),
            'carrera'      => Sanitizer::clean((string) $this->input('carrera')),
            'municipio'    => Sanitizer::clean((string) $this->input('municipio', 'Guacara')),
            'direccion'    => Sanitizer::clean((string) $this->input('direccion', 'Núcleo Carabobo - Extensión Guacara')),
            'estado'       => Sanitizer::clean((string) $this->input('estado', 'Carabobo')),
            'sede'         => Sanitizer::clean((string) $this->input('sede', 'Guacara')),
            'nivel'        => Sanitizer::clean((string) $this->input('nivel')),
            'turno'        => Sanitizer::clean((string) $this->input('turno')),
            'condicion'    => Sanitizer::clean((string) $this->input('condicion', 'Regular')),
            'promedio'     => $this->filled('promedio') ? trim((string) $this->input('promedio')) : '15',
        ]);
    }

    public function rules(): array
    {
        return [
            'cedula'                => ['required', 'regex:' . self::REGEX_CEDULA, 'unique:profile,id_number'],
            'nacionalidad'          => ['required', 'in:V,E'],
            'telefono'              => ['required', 'string', 'max:20', 'regex:/^[0-9]+$/'],
            'nombres'               => ['required', 'string', 'max:100', 'regex:' . self::REGEX_SOLO_LETRAS],
            'apellidos'             => ['required', 'string', 'max:100', 'regex:' . self::REGEX_SOLO_LETRAS],
            'email'                 => ['required', 'email:rfc', 'max:100', 'unique:user_account,email'],
            'password'              => ['required', 'string', 'min:8', 'max:16', 'same:password_confirmation', 'regex:' . self::REGEX_CLAVE],
            'password_confirmation' => ['required'],
            'carrera'               => ['required', 'string', 'max:100'],
            'municipio'             => ['nullable', 'string', 'max:100'],
            'direccion'             => ['nullable', 'string', 'max:255'],
            'estado'                => ['nullable', 'string', 'max:100'],
            'sede'                  => ['nullable', 'string', 'max:100'],
            'nivel'                 => ['required', 'string', 'max:50'],
            'turno'                 => ['required', 'string', 'max:50'],
            'condicion'             => ['nullable', 'string', 'max:100'],
            'promedio'              => ['nullable', 'numeric', 'min:1', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'cedula.required'                => 'Debe ingresar la cédula de identidad.',
            'cedula.regex'                   => 'La cédula debe contener solo números (7 a 9 dígitos).',
            'cedula.unique'                  => 'Esta cédula ya está registrada en el sistema.',
            'nacionalidad.required'          => 'Debe seleccionar la nacionalidad.',
            'nacionalidad.in'                => 'La nacionalidad debe ser V o E.',
            'telefono.required'              => 'Debe ingresar el teléfono celular.',
            'telefono.regex'                 => 'El teléfono debe contener solo números.',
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
            'municipio.required'             => 'Debe ingresar el municipio o parroquia.',
            'direccion.required'             => 'Debe ingresar la dirección de habitación.',
            'estado.required'                => 'Debe seleccionar el estado de residencia.',
            'sede.required'                  => 'Debe seleccionar la sede de la UNEFA.',
            'nivel.required'                 => 'Debe seleccionar el nivel de estudio.',
            'turno.required'                 => 'Debe seleccionar el turno.',
            'condicion.required'             => 'Debe seleccionar la modalidad de ingreso.',
            'promedio.required'              => 'Debe ingresar el promedio de notas.',
            'promedio.numeric'               => 'El promedio debe ser un número.',
            'promedio.min'                   => 'El promedio debe ser mayor o igual a 1.',
            'promedio.max'                   => 'El promedio debe ser menor o igual a 20.',
        ];
    }
}