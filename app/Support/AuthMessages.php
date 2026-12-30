<?php

namespace App\Support;

final class AuthMessages
{
    public static function validation(): array
    {
        return [
            'login.required'    => 'Debe ingresar su cédula, usuario o correo institucional.',
            'login.min'         => 'El identificador ingresado no es válido.',
            'login.max'         => 'El identificador excede la longitud permitida.',
            'login.regex'       => 'El identificador contiene caracteres no permitidos.',
            'password.required' => 'Debe ingresar su contraseña.',
            'password.min'      => 'La contraseña debe tener al menos 6 caracteres.',
            'password.max'      => 'La contraseña excede la longitud permitida.',
            'device_name.max'   => 'El nombre del dispositivo excede el límite permitido.',
        ];
    }

    /**
     * Mensaje cuando la cuenta o IP está bloqueada por rate limiting.
     * Se muestra tras 3 intentos fallidos (cuenta/combo) o 10 intentos (IP).
     * El bloqueo dura 10 minutos y se desbloquea automáticamente.
     */
    public static function tooManyAttempts(int $minutes): string
    {
        $minutos = $minutes === 1 ? '1 minuto' : "{$minutes} minutos";

        return "Cuenta bloqueada temporalmente por demasiados intentos fallidos. Intente nuevamente en {$minutos}.";
    }

    public static function invalidCredentials(): string
    {
        return 'Credenciales inválidas o cuenta pendiente de aprobación.';
    }

    public static function noActiveRole(): string
    {
        return 'Su cuenta no tiene un rol activo asignado en el sistema.';
    }

    public static function accountInactive(): string
    {
        return 'Su cuenta no se encuentra activa o aprobada.';
    }

    public static function unauthenticated(): string
    {
        return 'Debe iniciar sesión para acceder a este recurso.';
    }

    public static function loginSuccess(): string
    {
        return 'Autenticación exitosa.';
    }

    public static function logoutSuccess(): string
    {
        return 'Sesión cerrada correctamente.';
    }

    public static function unauthorizedModule(): string
    {
        return 'No tiene permisos para acceder a este módulo.';
    }

    public static function unauthorizedDashboard(): string
    {
        return 'No tiene permisos para acceder a este panel.';
    }

    public static function unauthorizedCareer(): string
    {
        return 'No tiene autorización para consultar datos de otra carrera.';
    }

    public static function noAssignedCareer(): string
    {
        return 'No tiene una carrera asignada en el sistema.';
    }

    public static function noActivePeriod(): string
    {
        return 'No hay un período académico activo en el sistema.';
    }

    public static function directorCodeRequired(): string
    {
        return 'Se requiere el código de acceso exclusivo del Director.';
    }

    public static function directorCodeExpired(): string
    {
        return 'Código vencido. Se ha generado un nuevo código por 180 días.';
    }

    public static function directorCodeInvalid(): string
    {
        return 'Código de acceso del Director inválido o ya reemplazado.';
    }
}