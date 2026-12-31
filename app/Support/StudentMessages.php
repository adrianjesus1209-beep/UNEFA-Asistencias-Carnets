<?php

namespace App\Support;

class StudentMessages
{
    // ── Justificaciones ──────────────────────────────────────────
    public static function justificationStored(): string
    {
        return 'Justificativo consignado correctamente. Queda en estado Pendiente de revisión por Coordinación.';
    }

    // ── Carnet / Foto ────────────────────────────────────────────
    public static function carnetPhotoSaved(): string
    {
        return 'Fotografía del carnet guardada correctamente.';
    }

    public static function carnetPhotoSavedWeb(): string
    {
        return 'Fotografía del carnet actualizada correctamente.';
    }

    public static function carnetPhotoStoreFailed(): string
    {
        return 'No se pudo almacenar el archivo de fotografía.';
    }

    public static function profileNotFound(): string
    {
        return 'Perfil de estudiante no encontrado.';
    }

    // ── Inscripción ──────────────────────────────────────────────
    public static function notAuthenticated(): string
    {
        return 'Usuario no autenticado.';
    }

    public static function studentOnlyForEnrollment(): string
    {
        return 'Este módulo aplica únicamente para usuarios con rol Estudiante activo.';
    }

    public static function studentOnlyForEnroll(): string
    {
        return 'Solo los usuarios con rol Estudiante activo pueden inscribir semestre y materias.';
    }

    public static function noCareerAssigned(): string
    {
        return 'El estudiante no tiene una carrera asignada.';
    }

    public static function noActivePeriod(): string
    {
        return 'No hay un período académico activo.';
    }

    public static function noActivePeriodForEnroll(): string
    {
        return 'No hay un período académico activo para inscribir.';
    }

    public static function periodFinished(): string
    {
        return 'El período académico de esta carrera ya finalizó.';
    }

    public static function alreadyEnrolledInPeriod(): string
    {
        return 'Ya completaste tu inscripción en este período académico.';
    }

    public static function sectionsNotFound(): string
    {
        return 'Una o más secciones seleccionadas no pertenecen al período activo o carrera del estudiante.';
    }

    public static function duplicateSubject(): string
    {
        return 'No puedes inscribir más de una sección de la misma materia.';
    }

    public static function scheduleConflict(string $subjectA, string $subjectB, string $day): string
    {
        return "Choque de horario entre {$subjectA} y {$subjectB} el {$day}.";
    }

    public static function enrollmentSuccess(int $semester): string
    {
        return "Semestre {$semester} y materias inscritos correctamente.";
    }

    // ── Accesos ──────────────────────────────────────────────────
    public static function unauthorizedModule(): string
    {
        return 'No tiene permisos para acceder a este módulo.';
    }

    public static function unauthorizedSubject(): string
    {
        return 'No tienes acceso a esta materia.';
    }

    public static function accessDenied(): string
    {
        return 'Acceso denegado: el usuario no posee un perfil de estudiante activo.';
    }

}