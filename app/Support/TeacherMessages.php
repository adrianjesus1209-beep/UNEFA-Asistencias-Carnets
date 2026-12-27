<?php

namespace App\Support;

class TeacherMessages
{
    // ── Sesiones ─────────────────────────────────────────────────
    public static function sessionReady(): string
    {
        return 'Sesión de clase lista.';
    }

    public static function sessionNotFound(): string
    {
        return 'Sección no encontrada o no asignada al docente.';
    }

    public static function sessionClosedSuccess(): string
    {
        return 'Clase cerrada correctamente. Los estudiantes ya no podrán registrar asistencia.';
    }

    public static function sessionAlreadyClosed(): string
    {
        return 'Esta clase ya estaba cerrada.';
    }

    public static function sessionCloseNotFound(): string
    {
        return 'No se encontró la sesión de clase a cerrar.';
    }

    public static function sessionCloseForbidden(): string
    {
        return 'No puede cerrar una sesión que no le pertenece.';
    }

    // ── Asistencia ───────────────────────────────────────────────
    public static function attendanceSaved(): string
    {
        return 'Asistencia de estudiante guardada en la base de datos.';
    }

    public static function attendanceQrStudentNotFound(): string
    {
        return 'No se identificó al estudiante del carnet QR.';
    }

    public static function attendanceQrWrongRole(): string
    {
        return 'El QR escaneado corresponde a otro rol y no a un estudiante.';
    }

    public static function attendanceQrTeacherNotAllowed(): string
    {
        return 'El profesor solo puede colocar asistente por QR a estudiantes.';
    }

    public static function attendanceNotEnrolled(): string
    {
        return 'El estudiante no está inscrito en esta sección.';
    }

    // ── Foto de perfil ───────────────────────────────────────────
    public static function profilePhotoUpdated(): string
    {
        return 'Foto de perfil actualizada correctamente.';
    }

    public static function profilePhotoStoreFailed(): string
    {
        return 'No se pudo guardar la foto de perfil en el servidor.';
    }
}