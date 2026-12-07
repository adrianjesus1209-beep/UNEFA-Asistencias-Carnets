# Tareas pendientes del equipo Frontend

La entrega se reprogramo para enero, asi que hay margen para completar lo que quedo pendiente en la rama `Frontend`. Este documento concentra el trabajo, el reparto y los criterios de aceptacion.

> Este documento no incluye nombres. El reparto se hace por numero de responsable y cada integrante confirma su asignacion en el canal del equipo.

---

## Estado actual

Las vistas Blade existentes estan en `UnefaWeb/resources/views/dashboard/sections/`:

| Rol | Carpeta | Vistas |
| --- | --- | --- |
| Estudiante | `estudiante/` | inicio, carnet, carnet-foto, escaner, horario, asistencia, seguridad |
| Profesor | `profesor/` | inicio, carga, carnet, escaner-mod-b, sesion-activa, actas, seguridad |
| Coordinador | `coordinador/` | inicio, gestion-academica, inscripciones, carnetizacion |

Pendiente en el portal web:

- No existen las carpetas `director/` ni `super-admin/` en `dashboard/sections/`.
- `dashboard/index.blade.php` solo define la configuracion de 3 roles.
- `routes/web.php` solo acepta `estudiante`, `profesor` y `coordinador` en el parametro `rol`.
- `partials/dashboard/sidebar.blade.php` usa `estudiante` como valor por defecto cuando el rol no coincide.
- `auth/login.blade.php` solo tiene dos modalidades (Estudiantes y Personal) y redirige unicamente a estudiante o profesor.

---

## Reparto de tareas

| Responsable | Tarea | Entregable principal |
| --- | --- | --- |
| Responsable 1 | Vista de Director | `dashboard/sections/director/*` registrada en dashboard, sidebar y rutas |
| Responsable 2 | Vista de Super Administrador | `dashboard/sections/super-admin/*` registrada en dashboard, sidebar y rutas |
| Responsable 3 | Revision de los 5 roles en registro y acceso | Login, preinscripcion y rutas sin roles excluidos |

Regla de coordinacion: cada responsable trabaja solo su bloque, avisa cuando termina y no modifica los archivos del otro sin acordarlo. Los cambios compartidos (`dashboard/index.blade.php`, `routes/web.php`, `sidebar.blade.php`, `auth/login.blade.php`) se integran en el orden 1, 2 y 3 para evitar conflictos.

---

## 1. Vistas web faltantes por rol

### 1.1 Director (`/dashboard/director`)

Crear la carpeta `resources/views/dashboard/sections/director/` con las secciones que corresponden a sus permisos: `metrics.global`, `coordinator.assign` y `credential.view_own`.

Secciones minimas:

- **Inicio / metricas globales**: estadisticas institucionales (estudiantes, docentes, carreras, asistencias del periodo). Alimentar desde `profile`, `user_role`, `career`, `section_enrollment`, `attendance`.
- **Asignacion de coordinadores**: listar carreras y asignar el usuario coordinador. Persistir en `career.coordinator_id` y reflejar el rol en `user_role` (`role_id = 3`). Si el flujo exige clave secundaria, validar contra `user_account.security_pin_hash` del usuario que autoriza.
- **Carnet propio**: reutilizar `partials/dashboard/carnet-card.blade.php` y los datos de `user_role` (`credential_number`, `credential_issued_at`, `credential_expires_at`) y `user_account.qr_token`.

Registrar el rol en:

- `dashboard/index.blade.php` (`rolesConfig`): menu, datos de usuario y mapa de secciones.
- `routes/web.php`: agregar `director` a la lista permitida del parametro `rol`.
- `partials/dashboard/sidebar.blade.php`: entradas del menu del rol.
- `auth/login.blade.php`: destino de acceso para el rol.

### 1.2 Super Administrador (`/dashboard/super-admin`)

Crear la carpeta `resources/views/dashboard/sections/super-admin/` con las secciones de soporte tecnico. El rol tiene los 11 permisos, pero la vista solo debe exponer lo que el sistema realmente usa:

- **Inicio**: estado general del sistema y metricas globales.
- **Gestion de coordinadores y carreras**: alta y edicion de `career` y asignacion de `career.coordinator_id`. La asignacion formal corresponde al permiso `coordinator.assign`, que tambien posee el Director; el Super Administrador puede ejecutarla por tener todos los permisos.
- **PIN y 2FA**: consultar y restablecer `user_account.security_pin_hash`, `pin_expires_at` y `pin_updated_at`; gestionar codigos de `verification_code` (`2FA_Login`, `Pin_Reset`) y su vigencia.
- **Auditoria**: consulta de `audit_log` (usuario, accion, detalle, IP, fecha) y `failed_attempt` (IP, tipo de intento, identificador, fecha). Solo lectura.
- **Respaldos**: listar, ejecutar y descargar respaldos. Requiere el permiso `system.backup` y un endpoint del Backend; no simular la descarga.
- **Carnet propio**: mismo componente compartido del carnet.

Registrar el rol en los mismos cuatro puntos indicados para Director.

---

## 2. Respetar los 5 roles

Roles definidos en `system_role`:

| id | role_name | hierarchy_level | Permisos asignados |
| --- | --- | --- | --- |
| 1 | Super Administrator | 1 | 1 al 11 |
| 2 | Director | 2 | `coordinator.assign`, `metrics.global`, `credential.view_own` |
| 3 | Academic Coordinator | 3 | `metrics.global`, `student.validate_docs`, `credential.issue`, `schedule.manage`, `credential.view_own` |
| 4 | Teacher | 4 | `session.manage`, `attendance.scan`, `credential.view_own` |
| 5 | Student | 5 | `credential.view_own`, `schedule.view_own` |

Revisar que ninguno quede fuera del portal ni de los flujos de acceso:

- **Login** (`auth/login.blade.php`): las modalidades actuales solo cubren estudiante y personal. Agregar el acceso de Director y Super Administrador, y corregir el destino de Personal para que no envie siempre a `profesor`. El destino debe resolverse con el rol real de la sesion, no con un enlace fijo.
- **Preinscripcion** (`auth/registro.blade.php`): es el flujo publico de estudiantes; no debe permitir crear cuentas de Director o Super Administrador. Esos roles se asignan desde soporte tecnico. Verificar que el formulario no muestre opciones de rol que no correspondan.
- **Rutas** (`routes/web.php`): ampliar la lista permitida a los cinco roles con slugs consistentes (`estudiante`, `profesor`, `coordinador`, `director`, `super-admin`).
- **Sidebar**: eliminar el valor por defecto `estudiante` para roles desconocidos. Un rol no reconocido debe redirigir al login o mostrar error, nunca abrir el panel de estudiante.
- **Control de acceso**: la vista y el menu deben derivarse del rol de la sesion y de los permisos de `role_permission`, no de un parametro manipulable por URL.

---

## 3. Integracion directa en Laravel

Todo cambio nuevo va directo sobre las vistas de Laravel en `UnefaWeb/resources/views/` y sus archivos de soporte. No crear carpetas aisladas, prototipos sueltos ni copias fuera del proyecto.

Reglas:

- Usar `layouts/dashboard.blade.php` y los partials existentes (`page-header`, `breadcrumbs`, `kpi-card`, `status-badge`, `carnet-card`, `icon`).
- No dejar formularios simulados: nada de `action="#"`, `onsubmit="event.preventDefault()"` sin endpoint real ni botones que no hagan nada.
- Si el endpoint del Backend aun no existe, dejar el boton conectado a una ruta nombrada y el punto de integracion marcado con `TODO(backend)` en la misma vista. No inventar respuestas ni datos falsos presentados como reales.
- Usar `route()` para enlaces internos y `@csrf` en formularios POST.
- Si se agregan o cambian clases de Tailwind, recompilar el CSS:

```bash
cd UnefaWeb
npm run build:css
```

- Revisar la vista con el compilador de Blade antes de entregar:

```bash
cd UnefaWeb
./iniciar-vista-previa.sh
```

---

## 4. App movil (UnefaApp)

Verificar que los ultimos cambios de Profesor y Coordinador compilen limpio junto con la API del Backend.

Archivos relacionados:

- `UnefaApp/src/app/dashboard.tsx`
- `UnefaApp/src/components/dashboard/ProfesorDashboard.tsx`
- `UnefaApp/src/components/dashboard/CoordinadorDashboard.tsx`
- `UnefaApp/src/components/dashboard/CoordinadorGestionView.tsx`
- `UnefaApp/src/components/TeacherBottomNav.tsx`
- `UnefaApp/src/components/CoordinatorBottomNav.tsx`

Comandos obligatorios antes de entregar:

```bash
cd UnefaApp
npx tsc --noEmit
npx expo lint
npx expo-doctor
```

Ademas:

- Confirmar que la app apunta a la URL de la API definida por el equipo de Backend.
- Probar los flujos de Profesor (sesion activa, escaneo, actas) y Coordinador (gestion academica, inscripciones, carnetizacion).
- No declarar una tarea terminada si `tsc` o `expo lint` reportan errores.

---

## 5. Alcance de las vistas

Mientras se arman las vistas, incluir unicamente los botones, campos y secciones que el sistema va a usar segun los requerimientos. No agregar pantallas de adorno ni campos que despues no se conecten con la base de datos.

Checklist por seccion:

- Cada campo del formulario corresponde a una columna real de la base de datos.
- Cada boton ejecuta una accion del sistema (crear, editar, validar, consultar, descargar).
- Cada tabla muestra datos que existen en el esquema.
- Si un requerimiento no tiene tabla o columna que lo soporte, no se implementa la pantalla: se reporta al equipo de Base de Datos.

---

## 6. Campos de la base de datos por modulo

Referencia rapida de las tablas y columnas que las vistas deben consumir. El script completo es la fuente de verdad y vive en la rama `Database`.

### Seguridad, roles y autenticacion

| Tabla | Columnas relevantes |
| --- | --- |
| `system_role` | `role_name`, `hierarchy_level`, `description` |
| `permission` | `permission_key`, `permission_name`, `module` |
| `role_permission` | `role_id`, `permission_id` |
| `profile` | `career_id`, `id_number`, `id_type`, `first_name`, `middle_name`, `last_name`, `second_last_name`, `current_semester`, `has_dragged_subjects`, `address`, `phone`, `job_title`, `profile_picture` |
| `user_account` | `username`, `email`, `password_hash`, `qr_token`, `security_pin_hash`, `pin_expires_at`, `pin_updated_at`, `status` (`Pending`, `Approved`, `Rejected`, `Inactive`) |
| `user_role` | `role_id`, `is_active`, `credential_number`, `credential_issued_at`, `credential_expires_at` |
| `security_question` | `question_text` |
| `user_security_answer` | `user_id`, `question_id`, `answer_hash` |
| `verification_code` | `code`, `code_type` (`2FA_Login`, `Password_Reset`, `Security_Questions_Reset`, `Pin_Reset`), `expires_at`, `is_used` |
| `document_registration` | `file_name`, `file_path`, `file_type`, `status`, `observations` |

### Academico y pensum

| Tabla | Columnas relevantes |
| --- | --- |
| `career` | `career_code`, `career_name`, `coordinator_id` |
| `subject` | `career_id`, `subject_code`, `subject_name`, `semester`, `credit_units`, `display_order` |
| `course_prerequisite` | `subject_id`, `prerequisite_id` |
| `academic_period` | `period_name`, `start_date`, `end_date`, `duration_weeks`, `status` (`Active`, `Closed`, `Planned`) |
| `calendar_event` | `period_id`, `year`, `category`, `description`, `start_date`, `end_date` |

### Clases e inscripciones

| Tabla | Columnas relevantes |
| --- | --- |
| `teacher_subject` | `teacher_id`, `subject_id`, `assigned_by_id` |
| `section` | `subject_id`, `teacher_id`, `period_id`, `section_name`, `day_of_week`, `start_time`, `end_time`, `tolerance_minutes`, `classroom`, `status` |
| `section_enrollment` | `student_id`, `section_id`, `period_id`, `status`, `is_dragged`, `final_grade`, `validated_by_coordinator`, `is_cycle_closed` |

### Asistencias

| Tabla | Columnas relevantes |
| --- | --- |
| `class_session` | `section_id`, `period_id`, `opened_by_id`, `session_date`, `start_time`, `end_time`, `tolerance_minutes`, `session_type`, `week_number`, `status`, `observations` |
| `attendance` | `session_id`, `student_id`, `registered_by_id`, `attendance_status` (`Present`, `Absent`, `Excused`, `Late`), `registration_method` (`QR`, `Manual`), `observation`, `recorded_at` |

### Auditoria y control

| Tabla | Columnas relevantes |
| --- | --- |
| `audit_log` | `user_id`, `action`, `detail`, `ip_address`, `created_at` |
| `failed_attempt` | `ip_address`, `attempt_type`, `identifier`, `attempted_at` |

---

## 7. Criterios de aceptacion

- `/dashboard/director` y `/dashboard/super-admin` cargan con el layout y los partials existentes.
- Los cinco roles estan en `rolesConfig`, en el sidebar y en la lista permitida de `routes/web.php`.
- Ningun rol desconocido cae por defecto en el panel de estudiante.
- El login resuelve el destino segun el rol real de la sesion.
- No quedan formularios con `action="#"`, botones muertos ni rutas rotas.
- Cada campo visible corresponde a una columna de la base de datos.
- `npx tsc --noEmit` y `npx expo lint` pasan sin errores en `UnefaApp`.
- Los commits van a la rama `Frontend`, sin emojis y con mensajes descriptivos.

---

## 8. Coordinacion de entrega

- Actualizar la rama `Frontend` antes de empezar y trabajar por bloques pequenos.
- Coordinar con Backend los endpoints de cada accion y con Base de Datos cualquier campo faltante.
- Avisar en el canal del equipo cuando una tarea este lista para revision.
- Cada responsable confirma su asignacion antes de comenzar.
