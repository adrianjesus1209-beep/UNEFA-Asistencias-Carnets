<?php

namespace App\Support\Coordinator;

class CoordinatorMessages
{
    public const NO_ACTIVE_PERIOD             = 'No hay un período académico activo para crear sesiones.';
    public const NO_ACTIVE_PERIOD_SHORT       = 'No hay un período académico activo.';
    public const INTERNSHIP_SEMESTER_BLOCKED  = 'El 9.º semestre corresponde a Pasantías; solo se registran materias académicas del 1.º al 8.º semestre.';
    public const SECTION_IN_INTERNSHIP        = 'No se pueden abrir secciones de materias en el 9.º semestre (Pasantías).';
    public const SUBJECT_NOT_FOUND            = 'La materia indicada no existe.';
    public const SUBJECT_BELONGS_TO_CAREER    = 'No tienes permiso sobre esa materia.';
    public const SECTION_NOT_FOUND            = 'La sesión seleccionada no existe o no pertenece a tu carrera.';
    public const SECTION_NAME_REQUIRED        = 'Debes indicar o elegir un nombre de sesión.';
    public const SECTION_DUPLICATE            = 'Ya existe una sesión "%s" con esta materia activa. Si quieres cambiar su horario, edita la sesión existente.';
    public const TEACHER_NOT_FOUND            = 'El profesor seleccionado no existe.';
    public const TEACHER_INACTIVE             = 'El profesor seleccionado está inactivo; actívalo antes de asignarle clases.';
    public const TEACHER_REQUIRED_FIRST       = 'Selecciona o registra primero la sesión y luego elige el profesor a asignar.';
    public const TIME_END_BEFORE_START        = 'La hora de fin debe ser mayor a la hora de inicio en cada bloque de clase.';
    public const SCHEDULE_SAVED               = 'Sesión %s y %d bloque(s) de horario guardados correctamente.';
    public const CLASSROOM_REQUIRED           = 'El nombre del aula o laboratorio no puede estar vacío.';
    public const CLASSROOM_UPDATED            = 'Aula actualizada a "%s".';
    public const SECTION_DELETED              = 'Sesión %s eliminada y datos del profesor actualizados.';
    public const SCHEDULE_CLEARED             = 'Horario de la sección limpiado correctamente.';
    public const TEACHER_REMOVED              = 'Se quitó el profesor de la materia/sección.';
    public const TEACHER_UPDATED              = 'Profesor de la materia/sección actualizado correctamente.';
    public const TEACHER_ACTIVATED            = 'Profesor activado correctamente.';
    public const TEACHER_DEACTIVATED          = 'Profesor desactivado y retirado de las secciones asignadas.';
    public const TEACHER_DEACTIVATED_REASSIGN = 'Profesor desactivado y %d sección(es) reasignada(s) a otros docentes activos.';
    public const TEACHER_CREATED              = 'Profesor registrado correctamente.';
    public const TEACHER_ASSIGNED_ROLE        = 'Rol de profesor asignado conservando sus demás roles.';
    public const EMAIL_ALREADY_EXISTS         = 'Ya existe un usuario registrado con ese correo electrónico.';
    public const CEDULA_ALREADY_EXISTS        = 'Ya existe un usuario registrado con la cédula %s.';
    public const TEACHER_ROLE_NOT_FOUND       = 'No se encontró el rol de Profesor en el sistema.';
    public const SUBJECT_CODE_EXISTS          = 'Ya existe una materia con el código %s.';
    public const SUBJECT_CREATED              = 'Materia "%s" registrada en Semestre %d.';
    public const PHOTO_UPDATED                = 'Foto de perfil actualizada correctamente.';
    public const QR_TEACHER_NOT_FOUND         = 'No se encontró un profesor activo asociado al QR o credencial.';
    public const QR_NOT_TEACHER               = 'Solo el coordinador puede colocar asistente a un profesor mediante QR.';
    public const PERIOD_ACTIVE_EXISTS         = 'Ya existe un período académico activo. Debes terminarlo antes de registrar uno nuevo.';
    public const PERIOD_CREATED               = 'Período académico "%s" registrado y activado.';
    public const PERIOD_NOT_ACTIVE            = 'No hay ningún período académico activo para terminar.';
    public const PERIOD_MISMATCH              = 'El período indicado no corresponde al período activo actual.';
    public const PERIOD_CLOSED                = 'Período académico "%s" terminado; secciones y registros conectados pasaron a inactivo.';
    public const PROFILE_NOT_FOUND            = 'Perfil de usuario no encontrado.';
    public const USER_NOT_FOUND               = 'El usuario indicado no existe.';
}