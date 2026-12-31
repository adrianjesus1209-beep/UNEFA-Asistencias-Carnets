<?php

namespace App\Support;

class RecoveryMessages
{
    // ── checkCedula ──────────────────────────────────────────────
    public static function invalidCedula(): string
    {
        return 'Ingresa un número de cédula válido.';
    }

    public static function cedulaNotFound(string $idType, string $idNumber): string
    {
        return "La cédula {$idType}-{$idNumber} no se encuentra registrada en el sistema.";
    }

    public static function cedulaVerifiedWithQuestions(): string
    {
        return 'Cédula verificada. Preguntas de seguridad encontradas.';
    }

    public static function cedulaVerifiedNoQuestions(): string
    {
        return 'La cédula existe, pero esta cuenta no tiene preguntas de seguridad registradas.';
    }

    // ── verifySecurityQuestions / resetPassword / directorCode ───
    public static function cedulaNotRegistered(): string
    {
        return 'Cédula no registrada.';
    }

    public static function wrongSecurityAnswers(): string
    {
        return 'Una o ambas respuestas de seguridad son incorrectas.';
    }

    public static function answersVerified(): string
    {
        return 'Preguntas de seguridad comprobadas correctamente.';
    }

    // ── resetPasswordWithQuestions ───────────────────────────────
    public static function passwordUpdated(): string
    {
        return 'Contraseña actualizada correctamente. Ya puedes iniciar sesión.';
    }

    public static function passwordUpdateFailed(): string
    {
        return 'No se pudo actualizar la contraseña.';
    }

    // ── recoverDirectorAccessCode ────────────────────────────────
    public static function directorOnly(): string
    {
        return 'Esta opción está disponible únicamente para cuentas con rol Director.';
    }

    public static function directorCodeGenerated(): string
    {
        return 'Código de acceso de Director generado correctamente (vigente por 180 días).';
    }
}