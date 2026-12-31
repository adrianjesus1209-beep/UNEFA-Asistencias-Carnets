<?php

/**
 * Seeder de datos iniciales del sistema UNEFA.
 *
 * Inserta de forma segura (sin duplicar si se vuelve a ejecutar) los datos base:
 * - 5 roles jerarquicos (Super Administrator, Director, Academic Coordinator, Teacher, Student).
 * - 11 permisos del sistema y sus 24 asignaciones por rol.
 * - 5 preguntas de seguridad por defecto.
 * - Carrera inicial (Ingenieria de Sistemas), periodo academico activo (2026-1) y asignatura base.
 * - 5 cuentas de usuario (una por cada rol) con clave inicial Unefa#2026 y sus carnets.
 * - Codigos 2FA iniciales para Super Administrator (111111) y Director (222222).
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UnefaInitialDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('system_role')->insertOrIgnore([
            [
                'id' => 1,
                'role_name' => 'Super Administrator',
                'hierarchy_level' => 1,
                'description' => 'Soporte Tecnico Central / TI - Acceso exclusivo a Auditoria, Bitacora y Configuracion Global',
            ],
            [
                'id' => 2,
                'role_name' => 'Director',
                'hierarchy_level' => 2,
                'description' => 'Rector / Administrador de la Institucion - Asigna Coordinadores de Carrera y valida con clave secundaria',
            ],
            [
                'id' => 3,
                'role_name' => 'Academic Coordinator',
                'hierarchy_level' => 3,
                'description' => 'Control de Estudios - Valida Expedientes, Registra Horarios y Emite Carnets Digitales',
            ],
            [
                'id' => 4,
                'role_name' => 'Teacher',
                'hierarchy_level' => 4,
                'description' => 'Docente / Titular de Materia - Gestiona Sesiones de Clase y Asistencias mediante Escaneo QR',
            ],
            [
                'id' => 5,
                'role_name' => 'Student',
                'hierarchy_level' => 5,
                'description' => 'Alumno Regular Aprobado - Acceso a Carnet Digital, QR y Horario Academico',
            ],
        ]);

        DB::table('permission')->insertOrIgnore([
            ['id' => 1, 'permission_key' => 'audit.view', 'permission_name' => 'Ver Bitacora y Auditoria', 'module' => 'Seguridad', 'description' => 'Acceso al registro de auditoria del sistema'],
            ['id' => 2, 'permission_key' => 'system.backup', 'permission_name' => 'Gestionar Respaldos', 'module' => 'Seguridad', 'description' => 'Ejecutar y descargar respaldos de base de datos'],
            ['id' => 3, 'permission_key' => 'coordinator.assign', 'permission_name' => 'Asignar Coordinadores', 'module' => 'Direccion', 'description' => 'Asignar coordinadores de carrera con clave secundaria'],
            ['id' => 4, 'permission_key' => 'metrics.global', 'permission_name' => 'Ver Metricas Globales', 'module' => 'Direccion', 'description' => 'Visualizar estadisticas institucionales'],
            ['id' => 5, 'permission_key' => 'student.validate_docs', 'permission_name' => 'Validar Expedientes', 'module' => 'Coordinacion', 'description' => 'Aprobar o rechazar documentos de estudiantes'],
            ['id' => 6, 'permission_key' => 'credential.issue', 'permission_name' => 'Emitir Carnets', 'module' => 'Coordinacion', 'description' => 'Autorizar y emitir carnets por rol'],
            ['id' => 7, 'permission_key' => 'schedule.manage', 'permission_name' => 'Gestionar Horarios y Secciones', 'module' => 'Coordinacion', 'description' => 'Crear secciones, asignar docentes e inscribir alumnos'],
            ['id' => 8, 'permission_key' => 'session.manage', 'permission_name' => 'Abrir y Cerrar Clases', 'module' => 'Docencia', 'description' => 'Iniciar y finalizar sesiones de clase'],
            ['id' => 9, 'permission_key' => 'attendance.scan', 'permission_name' => 'Escanear QR y Registrar Asistencia', 'module' => 'Docencia', 'description' => 'Pasar asistencia mediante lector QR o manual'],
            ['id' => 10, 'permission_key' => 'credential.view_own', 'permission_name' => 'Ver Carnets Propios y QR', 'module' => 'General', 'description' => 'Visualizar carnets activos asociados a sus roles'],
            ['id' => 11, 'permission_key' => 'schedule.view_own', 'permission_name' => 'Ver Horario y Materias', 'module' => 'Estudiantes', 'description' => 'Consultar horario inscrito y record de materias'],
        ]);

        DB::table('role_permission')->insertOrIgnore([
            ['role_id' => 1, 'permission_id' => 1],
            ['role_id' => 1, 'permission_id' => 2],
            ['role_id' => 1, 'permission_id' => 3],
            ['role_id' => 1, 'permission_id' => 4],
            ['role_id' => 1, 'permission_id' => 5],
            ['role_id' => 1, 'permission_id' => 6],
            ['role_id' => 1, 'permission_id' => 7],
            ['role_id' => 1, 'permission_id' => 8],
            ['role_id' => 1, 'permission_id' => 9],
            ['role_id' => 1, 'permission_id' => 10],
            ['role_id' => 1, 'permission_id' => 11],
            ['role_id' => 2, 'permission_id' => 3],
            ['role_id' => 2, 'permission_id' => 4],
            ['role_id' => 2, 'permission_id' => 10],
            ['role_id' => 3, 'permission_id' => 4],
            ['role_id' => 3, 'permission_id' => 5],
            ['role_id' => 3, 'permission_id' => 6],
            ['role_id' => 3, 'permission_id' => 7],
            ['role_id' => 3, 'permission_id' => 10],
            ['role_id' => 4, 'permission_id' => 8],
            ['role_id' => 4, 'permission_id' => 9],
            ['role_id' => 4, 'permission_id' => 10],
            ['role_id' => 5, 'permission_id' => 10],
            ['role_id' => 5, 'permission_id' => 11],
        ]);

        DB::table('security_question')->insertOrIgnore([
            ['id' => 1, 'question_text' => '¿Cual es el nombre de tu primera mascota?'],
            ['id' => 2, 'question_text' => '¿Cual es tu ciudad de nacimiento?'],
            ['id' => 3, 'question_text' => '¿Cual es el segundo nombre de tu madre?'],
            ['id' => 4, 'question_text' => '¿Cual fue tu primer colegio o escuela?'],
            ['id' => 5, 'question_text' => '¿Cual es tu comida favorita?'],
        ]);

        DB::table('career')->insertOrIgnore([
            [
                'id' => 1,
                'career_code' => 'SYS-ING',
                'career_name' => 'Ingenieria de Sistemas',
                'coordinator_id' => null,
            ],
        ]);

        DB::table('academic_period')->insertOrIgnore([
            [
                'id' => 1,
                'period_name' => '2026-1',
                'start_date' => '2026-02-01',
                'end_date' => '2026-06-30',
                'duration_weeks' => 16,
                'status' => 'Active',
            ],
        ]);

        DB::table('subject')->insertOrIgnore([
            [
                'id' => 1,
                'career_id' => 1,
                'subject_code' => 'MAT-101',
                'subject_name' => 'Matematica I',
                'semester' => 1,
                'credit_units' => 4,
                'display_order' => 1,
            ],
        ]);

        $passwordHash = Hash::make('Unefa#2026');

        // Perfiles base para cada rol
        DB::table('profile')->insertOrIgnore([
            [
                'id' => 1,
                'career_id' => 1,
                'id_number' => '10000001',
                'id_type' => 'V',
                'first_name' => 'Carlos',
                'middle_name' => 'Eduardo',
                'last_name' => 'Mendoza',
                'second_last_name' => 'Rivas',
                'current_semester' => 1,
                'has_dragged_subjects' => false,
                'address' => 'Sede Central UNEFA',
                'phone' => '04120000001',
                'job_title' => 'Super Administrador TI',
                'profile_picture' => null,
            ],
            [
                'id' => 2,
                'career_id' => 1,
                'id_number' => '10000002',
                'id_type' => 'V',
                'first_name' => 'Roberto',
                'middle_name' => 'Antonio',
                'last_name' => 'Salazar',
                'second_last_name' => 'Pena',
                'current_semester' => 1,
                'has_dragged_subjects' => false,
                'address' => 'Sede Central UNEFA',
                'phone' => '04120000002',
                'job_title' => 'Director de Nucleo',
                'profile_picture' => null,
            ],
            [
                'id' => 3,
                'career_id' => 1,
                'id_number' => '10000003',
                'id_type' => 'V',
                'first_name' => 'Maria',
                'middle_name' => 'Fernanda',
                'last_name' => 'Castillo',
                'second_last_name' => 'Gomez',
                'current_semester' => 1,
                'has_dragged_subjects' => false,
                'address' => 'Sede Central UNEFA',
                'phone' => '04120000003',
                'job_title' => 'Coordinadora Academica',
                'profile_picture' => null,
            ],
            [
                'id' => 4,
                'career_id' => 1,
                'id_number' => '10000004',
                'id_type' => 'V',
                'first_name' => 'Jose',
                'middle_name' => 'Gregorio',
                'last_name' => 'Herrera',
                'second_last_name' => 'Ruiz',
                'current_semester' => 1,
                'has_dragged_subjects' => false,
                'address' => 'Sede Central UNEFA',
                'phone' => '04120000004',
                'job_title' => 'Docente Titular',
                'profile_picture' => null,
            ],
            [
                'id' => 5,
                'career_id' => 1,
                'id_number' => '10000005',
                'id_type' => 'V',
                'first_name' => 'Luis',
                'middle_name' => 'Alejandro',
                'last_name' => 'Torres',
                'second_last_name' => 'Diaz',
                'current_semester' => 1,
                'has_dragged_subjects' => false,
                'address' => 'Sede Central UNEFA',
                'phone' => '04120000005',
                'job_title' => 'Estudiante Regular',
                'profile_picture' => null,
            ],
        ]);

        // Cuentas de acceso (Clave para todos: Unefa#2026)
        DB::table('user_account')->insertOrIgnore([
            [
            'id' => 1,
            'profile_id' => 1,
            'username' => 'superadmin',
            'email' => 'superadmin@unefa.edu.ve',
            'password_hash' => $passwordHash,
            'qr_token' => 'UNEFA-QR-V10000001',
            'security_pin_hash' => null,
            'pin_expires_at' => null,
            'pin_updated_at' => null,
            'status' => 'Approved',
            ],
            [
            'id' => 2,
            'profile_id' => 2,
            'username' => 'director',
            'email' => 'director@unefa.edu.ve',
            'password_hash' => $passwordHash,
            'qr_token' => 'UNEFA-QR-V10000002',
            'security_pin_hash' => null,
            'pin_expires_at' => null,
            'pin_updated_at' => null,
            'status' => 'Approved',
            ],
            [
            'id' => 3,
            'profile_id' => 3,
            'username' => 'coordinador',
            'email' => 'coordinador@unefa.edu.ve',
            'password_hash' => $passwordHash,
            'qr_token' => 'UNEFA-QR-V10000003',
            'security_pin_hash' => null,
            'pin_expires_at' => null,
            'pin_updated_at' => null,
            'status' => 'Approved',
            ],
            [
            'id' => 4,
            'profile_id' => 4,
            'username' => 'docente',
            'email' => 'docente@unefa.edu.ve',
            'password_hash' => $passwordHash,
            'qr_token' => 'UNEFA-QR-V10000004',
            'security_pin_hash' => null,
            'pin_expires_at' => null,
            'pin_updated_at' => null,
            'status' => 'Approved',
            ],
            [
            'id' => 5,
            'profile_id' => 5,
            'username' => 'estudiante',
            'email' => 'estudiante@unefa.edu.ve',
            'password_hash' => $passwordHash,
            'qr_token' => 'UNEFA-QR-V10000005',
            'security_pin_hash' => null,
            'pin_expires_at' => null,
            'pin_updated_at' => null,
            'status' => 'Approved',
            ],
        ]);

        // Vincular Coordinador (ID 3) a Ingenieria de Sistemas
        DB::table('career')->where('id', 1)->update(['coordinator_id' => 3]);
        $now = now();
        $expires = now()->addYear();
        DB::table('user_role')->insertOrIgnore([
            [
            'id' => 1,
            'user_id' => 1,
            'role_id' => 1,
            'is_active' => true,
            'credential_number' => 'CARNET-ADMIN-0001',
            'credential_issued_at' => $now,
            'credential_expires_at' => $expires,
            ],
            [
            'id' => 2,
            'user_id' => 2,
            'role_id' => 2,
            'is_active' => true,
            'credential_number' => 'CARNET-DIR-0002',
            'credential_issued_at' => $now,
            'credential_expires_at' => $expires,
            ],
            [
            'id' => 3,
            'user_id' => 3,
            'role_id' => 3,
            'is_active' => true,
            'credential_number' => 'CARNET-COORD-0003',
            'credential_issued_at' => $now,
            'credential_expires_at' => $expires,
            ],
            [
            'id' => 4,
            'user_id' => 4,
            'role_id' => 4,
            'is_active' => true,
            'credential_number' => 'CARNET-DOC-0004',
            'credential_issued_at' => $now,
            'credential_expires_at' => $expires,
            ],
            [
            'id' => 5,
            'user_id' => 5,
            'role_id' => 5,
            'is_active' => true,
            'credential_number' => 'CARNET-EST-0005',
            'credential_issued_at' => $now,
            'credential_expires_at' => $expires,
            ],
        ]);

        // Codigos 2FA iniciales para Super Administrator (111111) y Director (222222)
        DB::table('verification_code')->insertOrIgnore([
            [
            'id' => 1,
            'user_id' => 1,
            'code' => '111111',
            'code_type' => '2FA_Login',
            'expires_at' => now()->addDays(180),
            'is_used' => false,
            'created_at' => $now,
            ],
            [
            'id' => 2,
            'user_id' => 2,
            'code' => '222222',
            'code_type' => '2FA_Login',
            'expires_at' => now()->addDays(180),
            'is_used' => false,
            'created_at' => $now,
            ],
        ]);
    }
}
