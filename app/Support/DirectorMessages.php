<?php

namespace App\Support;

class DirectorMessages
{
    public const COORDINATOR_REGISTERED       = 'Coordinador registrado correctamente.';
    public const COORDINATOR_DEACTIVATED      = 'Coordinador desactivado correctamente.';
    public const COORDINATOR_ACTIVATED        = 'Coordinador activado correctamente.';
    public const COORDINATOR_ASSIGNED         = 'Coordinador asignado correctamente a la carrera.';
    public const COORDINATOR_REMOVED_FROM_CAREER = 'Coordinador eliminado de la carrera correctamente.';
    public const CAREER_REGISTERED            = 'Carrera registrada correctamente.';
    public const CARNET_PHOTO_UPDATED         = 'Fotografía del carnet actualizada correctamente.';
    public const TEACHER_ASSIGNED_COORDINATOR = '%s ahora también es coordinador de %s.';

    public const UNAUTHORIZED_DASHBOARD = 'No está autorizado para acceder a este panel.';

    public const ERR_COORDINATOR_NOT_FOUND     = 'El coordinador indicado no existe.';
    public const ERR_CAREER_NOT_FOUND          = 'La carrera indicada no existe.';
    public const ERR_CAREER_ASSIGN_NOT_FOUND   = 'La carrera seleccionada para asignar no existe.';
    public const ERR_CAREER_ALREADY_HAS_COORD  = 'La carrera %s ya tiene un coordinador asignado. Cada carrera solo puede tener uno.';
    public const ERR_CAREER_ALREADY_HAS_COORD_NAME = 'La carrera %s ya tiene asignado a %s. Cada carrera solo puede tener un coordinador.';
    public const ERR_TEACHER_ALREADY_COORD     = 'Este profesor ya es el coordinador de %s.';
    public const ERR_EMAIL_TAKEN               = 'Ya existe un usuario registrado con ese correo electrónico.';
    public const ERR_ID_NUMBER_TAKEN           = 'Ya existe un perfil registrado con ese número de cédula.';
    public const ERR_ROLE_NOT_FOUND            = 'No se encontró el rol de Coordinador Académico en el sistema.';
    public const ERR_TEACHER_NOT_ACTIVE        = 'El profesor seleccionado no existe o no está activo.';
    public const ERR_TEACHER_NO_TEACHER_ROLE   = 'El usuario seleccionado no posee un rol docente activo.';
    public const ERR_COORDINATOR_INACTIVE      = 'La cuenta del coordinador no está activa o aprobada.';
    public const ERR_USER_NOT_COORDINATOR      = 'El usuario seleccionado no tiene el rol de Coordinador Académico activo.';
    public const ERR_CANNOT_DEACTIVATE_SELF    = 'No puedes desactivar tu propia cuenta desde este panel.';
    public const ERR_CAREER_CODE_TAKEN         = 'Ya existe una carrera con ese código.';
    public const ERR_FIELDS_REQUIRED           = 'Todos los campos obligatorios deben estar completos.';
    public const ERR_CAREER_FIELDS_REQUIRED    = 'El código y el nombre de la carrera son obligatorios.';
    public const ERR_CAREER_COORD_NOT_ACTIVE   = 'El coordinador seleccionado no está activo.';
    public const ERR_ASSIGN_COORDINATOR_FAILED = 'No fue posible actualizar el coordinador de la carrera.';

    // Audit log action labels
    public const ACTION_LABELS = [
        'LOGIN_SUCCESS'                       => 'Inicio de sesión (Web)',
        'LOGIN_FAILED'                        => 'Intento fallido de sesión (Web)',
        'LOGOUT'                              => 'Cierre de sesión (Web)',
        'API_LOGIN_SUCCESS'                   => 'Inicio de sesión (App)',
        'API_LOGIN_FAILED'                    => 'Intento fallido de sesión (App)',
        'API_LOGOUT'                          => 'Cierre de sesión (App)',
        'teacher.dashboard.view'              => 'Consulta de panel docente',
        'coordinator.dashboard.view'          => 'Consulta de panel de coordinación',
        'DIRECTOR_REGISTER_COORDINATOR'       => 'Registro de coordinador',
        'DIRECTOR_ASSIGN_COORDINATOR'         => 'Asignación de coordinador',
        'DIRECTOR_ASSIGN_TEACHER_COORDINATOR' => 'Asignación de coordinación a profesor',
        'DIRECTOR_REMOVE_COORDINATOR'         => 'Eliminación de coordinador en carrera',
        'DIRECTOR_DEACTIVATE_COORDINATOR'     => 'Desactivación de coordinador',
        'DIRECTOR_ACTIVATE_COORDINATOR'       => 'Activación de coordinador',
        'DIRECTOR_REGISTER_CAREER'            => 'Registro de carrera',
        'DIRECTOR_UPDATE_CARNET_PHOTO'        => 'Actualización de foto de carnet del director',
    ];
}