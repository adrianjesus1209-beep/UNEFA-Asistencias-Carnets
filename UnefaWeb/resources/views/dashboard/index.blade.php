@php
    $rolesConfig = [
        'estudiante' => [
            'tituloRol' => 'Estudiante',
            'marcaHeader' => 'UNEFA · ESTUDIANTES',
            'subtituloHeader' => 'Vicerrectorado Académico · Control de Estudios',
            'insigniaRol' => 'ROL: ESTUDIANTE',
            'tituloMenu' => 'Navegación Académica',
            'usuario' => [
                'nombreHeader' => 'Carlos González',
                'nombreCorto' => 'Carlos E. González M.',
                'nombreCompleto' => 'Carlos Eduardo González Márquez',
                'cedula' => 'V-28.450.123',
                'carrera' => 'Ingeniería de Sistemas',
                'carreraCodigo' => 'ING-SIS-10',
                'nucleo' => 'Núcleo Carabobo',
                'semestre' => 'Semestre 6',
                'turno' => 'Diurno',
                'serial' => 'UNEFA-2026-EST-008492',
                'vigencia' => '31/12/2026',
            ],
            'menu' => [
                ['clave' => 'inicio', 'etiqueta' => 'Inicio', 'icono' => 'home'],
                ['clave' => 'carnet', 'etiqueta' => 'Mi Carnet Digital QR', 'icono' => 'id-card', 'activos' => ['carnet', 'carnet-foto']],
                ['clave' => 'escaner', 'etiqueta' => 'Registrar Asistencia', 'icono' => 'scan-qr'],
                ['clave' => 'horario', 'etiqueta' => 'Horario y Materias', 'icono' => 'calendar'],
                ['clave' => 'asistencia', 'etiqueta' => 'Historial de Asistencia', 'icono' => 'check-square'],
                ['clave' => 'seguridad', 'etiqueta' => 'Seguridad de Cuenta', 'icono' => 'shield'],
            ],
            'notificaciones' => [
                [
                    'titulo' => 'Asistencia registrada: Bases de Datos II',
                    'detalle' => 'Estado actualizado a PRESENTE (Modalidad A) · Hoy, 08:52 AM',
                    'noLeida' => true,
                ],
                [
                    'titulo' => 'Fotografía de carnet aprobada',
                    'detalle' => 'Coordinación validó tu foto. PDF 300 DPI y Modalidad B habilitados · Ayer',
                    'noLeida' => true,
                ],
                [
                    'titulo' => 'Planilla de Inscripción 2026-II disponible',
                    'detalle' => 'Descarga oficial habilitada en Horario y Materias · 24 Nov',
                    'noLeida' => false,
                ],
            ],
            'secciones' => [
                'inicio' => [
                    'vista' => 'dashboard.sections.estudiante.inicio',
                    'tituloPagina' => 'Panel Principal — UNEFA Estudiantes',
                    'descripcionPagina' => 'Panel principal del estudiante del portal UNEFA',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio'],
                        ['texto' => 'Panel Principal'],
                    ],
                ],
                'carnet' => [
                    'vista' => 'dashboard.sections.estudiante.carnet',
                    'tituloPagina' => 'Mi Carnet Digital QR — UNEFA Estudiantes',
                    'descripcionPagina' => 'Carnet Digital Institucional UNEFA con código QR dinámico',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Mi Carnet Digital QR'],
                    ],
                ],
                'carnet-foto' => [
                    'vista' => 'dashboard.sections.estudiante.carnet-foto',
                    'tituloPagina' => 'Actualizar Fotografía 3:4 — UNEFA Estudiantes',
                    'descripcionPagina' => 'Carga y recorte de fotografía institucional 3:4 para el carnet digital',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Mi Carnet Digital QR', 'url' => 'carnet'],
                        ['texto' => 'Actualizar Fotografía'],
                    ],
                ],
                'escaner' => [
                    'vista' => 'dashboard.sections.estudiante.escaner',
                    'tituloPagina' => 'Registrar Asistencia QR — UNEFA Estudiantes',
                    'descripcionPagina' => 'Registro de asistencia por código QR dinámico en aula (Modalidad A)',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Registrar Asistencia (Modalidad A)'],
                    ],
                ],
                'horario' => [
                    'vista' => 'dashboard.sections.estudiante.horario',
                    'tituloPagina' => 'Horario y Materias — UNEFA Estudiantes',
                    'descripcionPagina' => 'Horario semanal de clases y resumen de carga académica inscrita',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Horario y Materias'],
                    ],
                ],
                'asistencia' => [
                    'vista' => 'dashboard.sections.estudiante.asistencia',
                    'tituloPagina' => 'Historial de Asistencia — UNEFA Estudiantes',
                    'descripcionPagina' => 'Seguimiento acumulado de asistencias, tardanzas e inasistencias por asignatura',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Historial de Asistencia'],
                    ],
                ],
                'seguridad' => [
                    'vista' => 'dashboard.sections.estudiante.seguridad',
                    'tituloPagina' => 'Seguridad de Cuenta — UNEFA Estudiantes',
                    'descripcionPagina' => 'Preguntas de seguridad, control de sesión e inactividad del portal',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Seguridad de Cuenta'],
                    ],
                ],
            ],
        ],
        'profesor' => [
            'tituloRol' => 'Docente',
            'marcaHeader' => 'UNEFA · DOCENTES',
            'subtituloHeader' => 'Vicerrectorado Académico · Control de Cátedra',
            'insigniaRol' => 'ROL: DOCENTE',
            'insigniaClase' => 'border-unefa-gold bg-unefa-gold text-unefa-navy font-black',
            'tituloMenu' => 'Gestión de Cátedra',
            'canalBadge' => 'STAFF',
            'tituloNotificaciones' => 'Sala Docente',
            'tituloLogout' => '¿Cerrar sesión docente?',
            'mensajeLogout' => 'Se revocará su sesión activa en Redis y se desconectará su suscripción a las salas de aula en tiempo real.',
            'mensajeExpirada' => 'Tu sesión docente se cerró automáticamente tras 10 minutos de inactividad (RF-05). Inicia sesión nuevamente por la pestaña Personal.',
            'usuario' => [
                'nombreHeader' => 'Prof. Elena Rivas',
                'nombreMovil' => 'Prof. Elena C. Rivas M.',
                'nombreCorto' => 'Prof. Elena C. Rivas M.',
                'nombreCompleto' => 'Elena Carolina Rivas Mendoza',
                'nombreConTitulo' => 'Prof. Elena Carolina Rivas Mendoza',
                'cedula' => 'V-14.230.890',
                'subtituloMovil' => 'V-14.230.890 · Canal STAFF',
                'cargo' => 'Docente Titular · Ing. de Sistemas',
                'carrera' => 'Ingeniería de Sistemas',
                'nucleo' => 'Núcleo Carabobo',
                'serial' => 'UNEFA-2026-DOC-001248',
                'vigencia' => '31/12/2026',
                'avatarSvg' => "data:image/svg+xml;utf8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 180 240'%3E%3Crect width='180' height='240' fill='%23e9eef6'/%3E%3Ccircle cx='90' cy='82' r='34' fill='%230b2545'/%3E%3Cpath d='M48 92 C48 56 64 42 90 42 C116 42 132 56 132 92 L136 122 L44 122 Z' fill='%2306152a' opacity='0.35'/%3E%3Cpath d='M26 240 C34 174 58 148 90 148 C122 148 146 174 154 240 Z' fill='%23002855'/%3E%3Cpath d='M70 150 L90 192 L110 150 Z' fill='%23ffffff'/%3E%3Crect x='84' y='182' width='12' height='10' rx='2' fill='%23f2b807'/%3E%3C/svg%3E",
            ],
            'menu' => [
                ['clave' => 'inicio', 'etiqueta' => 'Inicio', 'icono' => 'home'],
                ['clave' => 'sesion-activa', 'etiqueta' => 'Sesión y QR Aula (Mod. A)', 'icono' => 'qr-grid'],
                ['clave' => 'escaner-mod-b', 'etiqueta' => 'Escanear Carnets (Mod. B)', 'icono' => 'scan-line'],
                ['clave' => 'carga', 'etiqueta' => 'Carga Horaria y Secciones', 'icono' => 'calendar'],
                ['clave' => 'actas', 'etiqueta' => 'Actas de Asistencia (PDF)', 'icono' => 'file-lines'],
                ['clave' => 'carnet', 'etiqueta' => 'Mi Carnet Docente', 'icono' => 'id-card'],
                ['clave' => 'seguridad', 'etiqueta' => 'Seguridad de Cuenta', 'icono' => 'shield'],
            ],
            'notificaciones' => [
                [
                    'titulo' => 'Escaneo recibido: Carlos González',
                    'detalle' => 'ING-SIS-601 (01S-2610-D1) · PRESENTE · Hace 1 min',
                    'noLeida' => true,
                ],
                [
                    'titulo' => 'Escaneo recibido: María Alejandra Ruiz',
                    'detalle' => 'ING-SIS-601 (01S-2610-D1) · PRESENTE · Hace 2 min',
                    'noLeida' => true,
                ],
                [
                    'titulo' => 'Cierre automático programado',
                    'detalle' => 'Recuerda cerrar las sesiones abiertas al finalizar tu bloque de clase.',
                    'noLeida' => true,
                ],
            ],
            'secciones' => [
                'inicio' => [
                    'vista' => 'dashboard.sections.profesor.inicio',
                    'tituloPagina' => 'Panel Principal — UNEFA Docentes',
                    'descripcionPagina' => 'Panel principal del docente del portal UNEFA',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio'],
                        ['texto' => 'Panel Principal'],
                    ],
                ],
                'sesion-activa' => [
                    'vista' => 'dashboard.sections.profesor.sesion-activa',
                    'tituloPagina' => 'Sesión Activa y QR Aula — UNEFA Docentes',
                    'descripcionPagina' => 'Control de sesión de clase en vivo y QR dinámico de aula (Modalidad A)',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Sesión y QR Aula (Mod. A)'],
                    ],
                ],
                'escaner-mod-b' => [
                    'vista' => 'dashboard.sections.profesor.escaner-mod-b',
                    'tituloPagina' => 'Escáner Carnets (Mod. B) — UNEFA Docentes',
                    'descripcionPagina' => 'Validación presencial de carnets estudiantiles QR (Modalidad B)',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Escanear Carnets (Mod. B)'],
                    ],
                ],
                'carga' => [
                    'vista' => 'dashboard.sections.profesor.carga',
                    'tituloPagina' => 'Carga Horaria y Secciones — UNEFA Docentes',
                    'descripcionPagina' => 'Carga horaria semanal, aulas asignadas y resumen de secciones del docente',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Carga Horaria y Secciones'],
                    ],
                ],
                'actas' => [
                    'vista' => 'dashboard.sections.profesor.actas',
                    'tituloPagina' => 'Actas de Asistencia PDF — UNEFA Docentes',
                    'descripcionPagina' => 'Consulta de acumulados y emisión de Actas de Asistencia oficiales en PDF (RF-13)',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Actas de Asistencia (PDF)'],
                    ],
                ],
                'carnet' => [
                    'vista' => 'dashboard.sections.profesor.carnet',
                    'tituloPagina' => 'Mi Carnet Docente — UNEFA Docentes',
                    'descripcionPagina' => 'Credencial digital institucional del personal docente UNEFA con QR dinámico',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Mi Carnet Docente'],
                    ],
                ],
                'seguridad' => [
                    'vista' => 'dashboard.sections.profesor.seguridad',
                    'tituloPagina' => 'Seguridad de Cuenta — UNEFA Docentes',
                    'descripcionPagina' => 'Preguntas de seguridad, control de sesión STAFF y auditoría de accesos',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Seguridad de Cuenta'],
                    ],
                ],
            ],
        ],
        'coordinador' => [
            'tituloRol' => 'Coordinador',
            'marcaHeader' => 'UNEFA · COORDINACIÓN',
            'subtituloHeader' => 'Decanato Académico · Supervisión de Carrera',
            'insigniaRol' => 'ROL: COORDINADOR',
            'insigniaClase' => 'border-unefa-gold bg-unefa-gold text-unefa-navy font-black',
            'tituloMenu' => 'Gestión de Carrera',
            'canalBadge' => 'STAFF',
            'usuario' => [
                'nombreHeader' => 'Marcos Peña',
                'nombreMovil' => 'Dr. Marcos Peña',
                'nombreCorto' => 'Dr. Marcos Peña C.',
                'nombreCompleto' => 'Dr. Marcos Peña Colmenares',
                'cedula' => 'V-11.234.567',
                'subtituloMovil' => 'V-11.234.567 · Coordinación',
                'cargo' => 'Coordinador · Ing. de Sistemas',
                'carrera' => 'Ingeniería de Sistemas',
                'carreraCodigo' => 'ING-SIS-10',
                'nucleo' => 'Núcleo Caracas',
                'serial' => 'COORD-SIS-2026',
                'vigencia' => '31/12/2026',
            ],
            'menu' => [
                ['clave' => 'inicio', 'etiqueta' => 'Inicio', 'icono' => 'home'],
                ['clave' => 'gestion-academica', 'etiqueta' => 'Gestión Académica', 'icono' => 'calendar'],
                ['clave' => 'inscripciones', 'etiqueta' => 'Inscripciones y Arrastres', 'icono' => 'clipboard-check'],
                ['clave' => 'carnetizacion', 'etiqueta' => 'Carnetización y Expedientes', 'icono' => 'shield-check'],
                ['clave' => 'carnet', 'etiqueta' => 'Mi Carnet Digital', 'icono' => 'id-card'],
            ],
            'notificaciones' => [
                ['titulo' => 'Expedientes por validar', 'detalle' => '14 fotografías 3:4 pendientes de revisión en Carnetización.', 'noLeida' => true],
                ['titulo' => 'Inscripciones pendientes', 'detalle' => '19 solicitudes de matrícula requieren validación de coordinación.', 'noLeida' => true],
                ['titulo' => 'Periodo académico 2026-II', 'detalle' => 'Periodo abierto bajo supervisión de Coordinación.', 'noLeida' => false],
            ],
            'secciones' => [
                'inicio' => [
                    'vista' => 'dashboard.sections.coordinador.inicio',
                    'tituloPagina' => 'Panel de Coordinación Académica — UNEFA',
                    'descripcionPagina' => 'Métricas globales de carrera, supervisión docente y accesos de gestión académica',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio'],
                        ['texto' => 'Panel de Coordinación'],
                    ],
                ],
                'gestion-academica' => [
                    'vista' => 'dashboard.sections.coordinador.gestion-academica',
                    'tituloPagina' => 'Gestión Académica y Horarios — UNEFA Coordinación',
                    'descripcionPagina' => 'Control de periodos académicos, asignación de asignaturas, secciones y horarios',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Gestión Académica'],
                    ],
                ],
                'inscripciones' => [
                    'vista' => 'dashboard.sections.coordinador.inscripciones',
                    'tituloPagina' => 'Inscripciones y Arrastres — UNEFA Coordinación',
                    'descripcionPagina' => 'Validación de inscripciones por sección y control de materias arrastradas',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Inscripciones y Arrastres'],
                    ],
                ],
                'carnetizacion' => [
                    'vista' => 'dashboard.sections.coordinador.carnetizacion',
                    'tituloPagina' => 'Carnetización y Expedientes — UNEFA Coordinación',
                    'descripcionPagina' => 'Validación de recaudos, fotografías 3:4 y emisión de carnets institucionales',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Carnetización y Expedientes'],
                    ],
                ],
                'carnet' => [
                    'vista' => 'dashboard.sections.coordinador.carnet',
                    'tituloPagina' => 'Mi Carnet Digital — UNEFA Coordinación',
                    'descripcionPagina' => 'Credencial digital institucional del coordinador académico con código QR dinámico',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Mi Carnet Digital'],
                    ],
                ],
            ],
        ],
        'director' => [
            'tituloRol' => 'Director',
            'marcaHeader' => 'UNEFA · DIRECCIÓN',
            'subtituloHeader' => 'Rectorado / Dirección Institucional',
            'insigniaRol' => 'ROL: DIRECTOR',
            'insigniaClase' => 'border-unefa-gold bg-unefa-gold text-unefa-navy font-black',
            'tituloMenu' => 'Dirección Institucional',
            'canalBadge' => 'DIRECCIÓN',
            'usuario' => [
                'nombreHeader' => 'Gral. Rafael Mendoza',
                'nombreMovil' => 'Gral. Rafael Mendoza',
                'nombreCorto' => 'Gral. Rafael E. Mendoza V.',
                'nombreCompleto' => 'Rafael Eduardo Mendoza Valera',
                'cedula' => 'V-09.845.210',
                'subtituloMovil' => 'V-09.845.210 · Dirección',
                'cargo' => 'Director Institucional',
                'carrera' => 'Dirección General',
                'carreraCodigo' => 'DIR-NAC-01',
                'nucleo' => 'Sede Central UNEFA',
                'serial' => 'UNEFA-2026-DIR-000012',
                'vigencia' => '31/12/2026',
            ],
            'menu' => [
                ['clave' => 'inicio', 'etiqueta' => 'Inicio y Métricas', 'icono' => 'home'],
                ['clave' => 'coordinadores', 'etiqueta' => 'Asignar Coordinadores', 'icono' => 'users'],
                ['clave' => 'carnet', 'etiqueta' => 'Mi Carnet Digital', 'icono' => 'id-card'],
            ],
            'notificaciones' => [
                ['titulo' => 'Carrera sin coordinador asignado', 'detalle' => 'Ingeniería de Sistemas (SYS-ING) aún no tiene coordinador asignado.', 'noLeida' => true],
                ['titulo' => 'Período 2026-1 activo', 'detalle' => 'Seguimiento global de matrículas y asistencias habilitado.', 'noLeida' => false],
            ],
            'secciones' => [
                'inicio' => [
                    'vista' => 'dashboard.sections.director.inicio',
                    'tituloPagina' => 'Panel de Dirección Institucional — UNEFA',
                    'descripcionPagina' => 'Indicadores institucionales, carreras y resumen ejecutivo',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio'],
                        ['texto' => 'Panel de Dirección'],
                    ],
                ],
                'coordinadores' => [
                    'vista' => 'dashboard.sections.director.coordinadores',
                    'tituloPagina' => 'Asignación de Coordinadores — UNEFA Dirección',
                    'descripcionPagina' => 'Designación de coordinadores de carrera con validación de PIN institucional',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Asignar Coordinadores'],
                    ],
                ],
                'carnet' => [
                    'vista' => 'dashboard.sections.director.carnet',
                    'tituloPagina' => 'Mi Carnet Digital — UNEFA Dirección',
                    'descripcionPagina' => 'Credencial digital institucional del Director con código QR dinámico',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Mi Carnet Digital'],
                    ],
                ],
            ],
        ],
        'super-admin' => [
            'tituloRol' => 'Super Administrador',
            'marcaHeader' => 'UNEFA · SOPORTE TI',
            'subtituloHeader' => 'Soporte Técnico Central · Seguridad y Auditoría',
            'insigniaRol' => 'ROL: SUPER ADMIN',
            'insigniaClase' => 'border-unefa-gold bg-unefa-gold text-unefa-navy font-black',
            'tituloMenu' => 'Administración TI',
            'canalBadge' => 'SOPORTE TI',
            'usuario' => [
                'nombreHeader' => 'Administrador TI',
                'nombreMovil' => 'Administrador Principal',
                'nombreCorto' => 'Administrador Principal S. U.',
                'nombreCompleto' => 'Administrador Principal Sistemas UNEFA',
                'cedula' => 'V-00.000.000',
                'subtituloMovil' => 'V-00.000.000 · Soporte TI',
                'cargo' => 'Super Administrador TI',
                'carrera' => 'Ingeniería de Sistemas',
                'carreraCodigo' => 'SYS-ING',
                'nucleo' => 'Sede Central UNEFA',
                'serial' => 'CARNET-ADMIN-0001',
                'vigencia' => '31/12/2027',
            ],
            'menu' => [
                ['clave' => 'inicio', 'etiqueta' => 'Inicio y Estado', 'icono' => 'home'],
                ['clave' => 'carreras', 'etiqueta' => 'Carreras y Coordinadores', 'icono' => 'users'],
                ['clave' => 'seguridad-pin', 'etiqueta' => 'PIN y Verificación 2FA', 'icono' => 'shield'],
                ['clave' => 'auditoria', 'etiqueta' => 'Auditoría y Bitácora', 'icono' => 'file-lines'],
                ['clave' => 'respaldos', 'etiqueta' => 'Respaldos del Sistema', 'icono' => 'download'],
                ['clave' => 'carnet', 'etiqueta' => 'Mi Carnet Digital', 'icono' => 'id-card'],
            ],
            'notificaciones' => [
                ['titulo' => 'Respaldo programado', 'detalle' => 'Última copia verificada hace 6 horas en almacenamiento seguro.', 'noLeida' => true],
                ['titulo' => 'Alertas de acceso', 'detalle' => '4 intentos fallidos de inicio de sesión registrados hoy.', 'noLeida' => true],
            ],
            'secciones' => [
                'inicio' => [
                    'vista' => 'dashboard.sections.super-admin.inicio',
                    'tituloPagina' => 'Panel de Soporte Técnico — UNEFA',
                    'descripcionPagina' => 'Estado general del sistema, métricas globales y resumen operativo',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio'],
                        ['texto' => 'Estado del Sistema'],
                    ],
                ],
                'carreras' => [
                    'vista' => 'dashboard.sections.super-admin.carreras',
                    'tituloPagina' => 'Carreras y Coordinadores — UNEFA Soporte TI',
                    'descripcionPagina' => 'Alta y edición de carreras académicas y designación de coordinadores',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Carreras y Coordinadores'],
                    ],
                ],
                'seguridad-pin' => [
                    'vista' => 'dashboard.sections.super-admin.seguridad-pin',
                    'tituloPagina' => 'PIN y Verificación 2FA — UNEFA Soporte TI',
                    'descripcionPagina' => 'Consulta y restablecimiento de PIN institucional y códigos de verificación',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'PIN y Verificación 2FA'],
                    ],
                ],
                'auditoria' => [
                    'vista' => 'dashboard.sections.super-admin.auditoria',
                    'tituloPagina' => 'Auditoría y Bitácora — UNEFA Soporte TI',
                    'descripcionPagina' => 'Consulta de solo lectura de bitácora del sistema e intentos fallidos',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Auditoría y Bitácora'],
                    ],
                ],
                'respaldos' => [
                    'vista' => 'dashboard.sections.super-admin.respaldos',
                    'tituloPagina' => 'Respaldos del Sistema — UNEFA Soporte TI',
                    'descripcionPagina' => 'Listado, ejecución y descarga de respaldos institucionales',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Respaldos del Sistema'],
                    ],
                ],
                'carnet' => [
                    'vista' => 'dashboard.sections.super-admin.carnet',
                    'tituloPagina' => 'Mi Carnet Digital — UNEFA Soporte TI',
                    'descripcionPagina' => 'Credencial digital institucional de Soporte Técnico Central con QR dinámico',
                    'breadcrumbs' => [
                        ['texto' => 'Inicio', 'url' => null],
                        ['texto' => 'Mi Carnet Digital'],
                    ],
                ],
            ],
        ],
    ];

    $rol = (is_string($rol ?? null) && array_key_exists($rol, $rolesConfig)) ? $rol : null;

    if ($rol === null) {
        $rolMeta = [
            'tituloRol' => 'Acceso no autorizado',
            'marcaHeader' => 'UNEFA · PORTAL',
            'subtituloHeader' => 'Control de Acceso Institucional',
            'insigniaRol' => 'ROL NO RECONOCIDO',
            'tituloMenu' => 'Control de Acceso',
            'usuario' => ['nombreHeader' => 'Invitado', 'cedula' => ''],
            'menu' => [],
            'notificaciones' => [],
        ];
        $usuario = $rolMeta['usuario'];
        $notificaciones = [];
        $seccion = 'inicio';
        $seccionMeta = [
            'vista' => null,
            'tituloPagina' => 'Acceso Restringido — UNEFA',
            'descripcionPagina' => 'Rol no reconocido o sesión sin autenticar',
            'breadcrumbs' => [['texto' => 'Acceso Restringido']],
        ];
        $breadcrumbs = $seccionMeta['breadcrumbs'];
    } else {
        $rolMeta = $rolesConfig[$rol];
        $usuario = $rolMeta['usuario'];
        $notificaciones = $rolMeta['notificaciones'];
        $seccionesRol = $rolMeta['secciones'] ?? [];
        $seccion = array_key_exists($seccion ?? 'inicio', $seccionesRol) ? $seccion : 'inicio';
        $seccionMeta = $seccionesRol[$seccion] ?? [
            'vista' => null,
            'tituloPagina' => 'Panel ' . $rolMeta['tituloRol'] . ' — UNEFA',
            'descripcionPagina' => 'Panel unificado de UNEFA para el rol ' . $rolMeta['tituloRol'],
            'breadcrumbs' => [['texto' => 'Inicio'], ['texto' => 'Panel ' . $rolMeta['tituloRol']]],
        ];

        // Resuelve enlaces de breadcrumbs internos del mismo rol.
        $breadcrumbs = array_map(function ($crumb) use ($rol) {
            if (!array_key_exists('url', $crumb)) {
                return $crumb;
            }
            $destSeccion = $crumb['url'] ?? 'inicio';
            return [
                'texto' => $crumb['texto'],
                'url' => route('dashboard', ['rol' => $rol, 'seccion' => $destSeccion]),
            ];
        }, $seccionMeta['breadcrumbs']);
    }
@endphp
@extends('layouts.dashboard')

@section('title', $seccionMeta['tituloPagina'])
@section('descripcion', $seccionMeta['descripcionPagina'])

@section('sidebar')
    @include('partials.dashboard.sidebar', [
        'rol' => $rol,
        'seccionActiva' => $seccion,
        'usuario' => $usuario,
        'menu' => $rolMeta['menu'],
        'tituloMenu' => $rolMeta['tituloMenu'],
        'canalBadge' => $rolMeta['canalBadge'] ?? 'v2.0',
    ])
@endsection

@section('breadcrumbs')
    @include('partials.dashboard.breadcrumbs', ['items' => $breadcrumbs])
@endsection

@section('content')
    @if($rol === null)
        <section aria-labelledby="unknownRoleTitle" class="bg-white border-[1.5px] border-unefa-red rounded-xl p-6 shadow-panel max-w-xl mx-auto">
            <h1 id="unknownRoleTitle" class="text-xl font-black text-unefa-navy">Rol de acceso no reconocido</h1>
            <p class="text-sm text-text-muted mt-2">Tu sesión no cuenta con un rol válido en el sistema. Inicia sesión nuevamente para ingresar a tu panel correspondiente.</p>
            <div class="mt-5">
                <a href="{{ route('login') }}" class="inline-flex items-center justify-center min-h-[2.75rem] px-5 py-2 rounded-lg bg-unefa-navy text-white text-sm font-extrabold no-underline hover:bg-unefa-navy-soft">
                    Volver al Inicio de Sesión
                </a>
            </div>
        </section>
    @elseif(!empty($seccionMeta['vista']))
        @include($seccionMeta['vista'], [
            'rol' => $rol,
            'seccion' => $seccion,
            'titular' => $usuario,
            'estudiante' => $usuario,
            'docente' => $usuario,
            'notificaciones' => $notificaciones,
        ])
    @endif
@endsection
