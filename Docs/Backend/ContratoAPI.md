# Contrato de API REST v1 (`/api/v1`)
## Sistema Integral de Asistencias y Carnetización Digital — UNEFA (SIA-UNEFA)

> [!NOTE]
> **Fuente de verdad, especificación OpenAPI y estándares IETF:**
> - **Especificación OpenAPI 3.1.0 (YAML):** [contrato-api.yaml](contrato-api.yaml)
> - **`Documentacion`:** [EspecificacionRequerimientos.md](../Requerimientos/EspecificacionRequerimientos.md), [ManualTecnicoSistema.md](../Manuales/Sistema/ManualTecnicoSistema.md) y [EspecificacionTecnicaDB.md](../Base%20de%20datos/EspecificacionTecnicaDB.md).
> - **`Backend`:** `routes/api.php`, controladores (`app/Http/Controllers/`), `FormRequests` (`app/Http/Requests/`) y servicios (`app/Services/`).
> - **`develop`:** `routes/api.php` y `UnefaApp/src/services/*.ts`.

---

## 1. Convenciones Generales y Estándares IETF

Este contrato adopta las siguientes normas de la **IETF (Internet Engineering Task Force)**:
- **RFC 9110 (HTTP Semantics):** Uso estricto de métodos (`GET`, `POST`, `PUT`), cabeceras de negociación (`Accept`, `Content-Type`) y códigos de estado HTTP.
- **RFC 6750 (Bearer Token Usage):** Autenticación stateless mediante cabecera `Authorization: Bearer <token>` emitida por Laravel Sanctum.
- **RFC 8259 (JSON) & RFC 3339 (Timestamps):** Cargas útiles en `application/json` (UTF-8) y marcas temporales ISO-8601 (`YYYY-MM-DD` y `YYYY-MM-DDTHH:mm:ss±HH:MM`).
- **RFC 9457 (Problem Details for HTTP APIs):** Referencia normativa para la evolución y estandarización de respuestas de error (`type`, `title`, `status`, `detail` / `message`).

| Aspecto | Especificación |
| :--- | :--- |
| **Base URL** | `/api/v1` (ej. `http://127.0.0.1:8000/api/v1`) |
| **Formato de intercambio** | `application/json` (RFC 8259) y `multipart/form-data` (RFC 7578) para carga de fotografía de carnet |
| **Cabeceras requeridas** | `Accept: application/json`, `Content-Type: application/json` |
| **Autenticación** | **Laravel Sanctum 4.5.0** — `Authorization: Bearer <token>` (RFC 6750, TTL: `12 horas`) |
| **Middlewares protegidos** | `auth:sanctum` + `active.user` (`EnsureUserIsActive`: verifica `user_account.status` activo; de lo contrario revoca el token y responde `401`/`403`) |
| **Protección contra fuerza bruta** | Máximo **5 intentos fallidos** en una ventana de **15 minutos** (`RateLimiter` + tabla `failed_attempt`) |
| **Campos ocultos en modelo** | `UserAccount` oculta `password_hash`, `security_token_hash`, `security_pin_hash` y `qr_token` en serializaciones directas del modelo |

### 1.1 Estado de Sincronización entre Ramas

| Rama | Endpoints API v1 | Observación |
| :--- | :---: | :--- |
| **`Backend`** | **19 implementados** | Contiene los módulos completos de Salud, Auth, Estudiante, Docente y Director. |
| **`develop`** | **5 implementados** | Solo incluye `/auth/login`, `/auth/logout`, `/me`, `/user` y `/ping` (pendiente de merge desde `Backend`). |
| **Planificados (Requerimientos)** | **5 pendientes** | `verify-2fa`, `auth/register`, `users/security-pin`, `credentials/my-cards` / `student/id-card` y `reports/attendance-pdf`. |

### 1.2 Códigos de Estado HTTP Estándar

| Código | Significado | Estructura típica de error |
| :---: | :--- | :--- |
| `200` | Operación exitosa | JSON específico del recurso |
| `201` | Recurso creado (`coordinators`, `careers`) | `{"ok": true, "message": "...", ...}` |
| `401` | No autenticado o token inválido/revocado | `{"message": "Unauthenticated."}` o mensaje `AuthMessages` |
| `403` | Usuario sin rol autorizado o cuenta inactiva | `{"message": "..."}` |
| `404` | Recurso no encontrado (sección, estudiante QR) | `{"message": "..."}` |
| `422` | Error de validación (`FormRequest`) o regla de negocio | `{"message": "...", "errors": {"campo": ["..."]}}` o `{"ok": false, "message": "..."}` |
| `429` | Bloqueo temporal por exceso de intentos de login | `{"message": "..."}` |
| `500` | Error interno del servidor | `{"message": "..."}` |

---

## 2. Endpoints Implementados (`origin/Backend`)

### 2.1 Salud y Diagnóstico

#### `GET /api/v1/health`
- **Nombre de ruta:** `api.health.public`
- **Autenticación:** Pública (sin token)
- **Propósito:** Verificar disponibilidad de la API.
- **Respuesta `200 OK`:**
```json
{
  "ok": true,
  "message": "API UNEFA accesible correctamente.",
  "time": "2026-12-03T14:30:00-04:00",
  "version": "1.0.0"
}
```

#### `GET /api/v1/ping`
- **Nombre de ruta:** `api.ping`
- **Autenticación:** `auth:sanctum`, `active.user`
- **Propósito:** Validar que el token Bearer sigue vigente y obtener el rol activo principal.
- **Respuesta `200 OK`:**
```json
{
  "ok": true,
  "message": "API UNEFA autenticada correctamente.",
  "user_id": 12,
  "role": "Student",
  "time": "2026-12-03T14:30:00-04:00"
}
```

---

### 2.2 Autenticación y Perfil de Sesión

#### `POST /api/v1/auth/login`
- **Nombre de ruta:** `api.login`
- **Controlador / Request:** `LoginController::__invoke` + `LoginRequest`
- **Autenticación:** Pública (Rate limit: 5 intentos / 15 min)
- **Body (`application/json`):**

| Campo | Tipo | Requerido | Reglas de validación |
| :--- | :--- | :---: | :--- |
| `login` | `string` | Condicional* | `min:3`, `max:120`, `regex:/^[a-zA-Z0-9._@\-]+$/`. También acepta alias `email`, `username` o combinación `nacionalidad` (`V`/`E`) + `cedula` (dígitos). |
| `password` | `string` | Sí | `min:6`, `max:128` |
| `device_name` | `string\|null` | No | `max:80` (identificador del dispositivo móvil; revoca token previo del mismo nombre) |
| `remember` | `boolean` | No | Uso principalmente web |

- **Respuesta `200 OK`:**
```json
{
  "message": "Inicio de sesión exitoso.",
  "token_type": "Bearer",
  "token": "1|laravel_sanctum_token...",
  "role": "Student",
  "user": {
    "id": 12,
    "username": "V28123456",
    "email": "estudiante@unefa.edu.ve",
    "status": "Approved",
    "profile": {
      "id": 12,
      "id_type": "V",
      "id_number": "28123456",
      "first_name": "Carlos",
      "last_name": "Pérez",
      "career_id": 1
    }
  }
}
```
- **Errores:** `401` (credenciales inválidas o cuenta inactiva), `422` (validación), `429` (bloqueo temporal por fuerza bruta).

#### `POST /api/v1/auth/logout`
- **Nombre de ruta:** `api.logout`
- **Controlador:** `LogoutController::__invoke`
- **Autenticación:** `auth:sanctum`, `active.user`
- **Propósito:** Revoca el token Sanctum actual y registra `API_LOGOUT` en `audit_log`.
- **Respuesta `200 OK`:**
```json
{
  "message": "Sesión cerrada correctamente."
}
```

#### `POST /api/v1/auth/change-password`
- **Nombre de ruta:** `api.auth.change_password`
- **Controlador / Request:** `PasswordController@update` + `ChangePasswordRequest`
- **Autenticación:** `auth:sanctum`, `active.user`
- **Body (`application/json`):**

| Campo | Tipo | Requerido | Reglas de validación |
| :--- | :--- | :---: | :--- |
| `current_password` | `string` | Sí | Debe coincidir con `password_hash` actual |
| `password` | `string` | Sí | `confirmed`, `min:8`, `max:16`, al menos 1 mayúscula, 1 minúscula, 1 dígito y 1 símbolo de `#$/&+/` |
| `password_confirmation` | `string` | Sí | Igual a `password` |

- **Respuesta `200 OK`:** `{"message": "Contraseña actualizada correctamente."}`
- **Errores:** `422` si `current_password` es incorrecta o falla la validación de formato/confirmación.

#### `GET /api/v1/me`
- **Nombre de ruta:** `api.me`
- **Autenticación:** `auth:sanctum`, `active.user`
- **Propósito:** Retorna el usuario autenticado con `profile.career` y `roles` activos (`is_active = 1`). Si posee rol activo `Student`, anexa datos académicos móviles (`enrollments`, `gpa`, `attendance_rate`, `active_period`).
- **Respuesta `200 OK`:**
```json
{
  "user": {
    "id": 12,
    "username": "V28123456",
    "email": "estudiante@unefa.edu.ve",
    "status": "Approved",
    "profile": {
      "id": 12,
      "first_name": "Carlos",
      "last_name": "Pérez",
      "career": {
        "id": 1,
        "career_code": "IS",
        "career_name": "Ingeniería de Sistemas"
      }
    },
    "roles": [
      {
        "id": 5,
        "role_name": "Student",
        "pivot": {
          "is_active": 1,
          "credential_number": "CARNET-EST-0012"
        }
      }
    ],
    "enrollments": [
      {
        "section_id": 4,
        "subject_code": "MAT-101",
        "subject_name": "Matemática I",
        "section_name": "01S-2610-D1",
        "teacher_name": "Prof. Juan Gómez",
        "classroom": "Aula 12",
        "schedule": "Lun 08:00 - 10:00",
        "day_of_week": "Monday",
        "start_time": "08:00:00",
        "end_time": "10:00:00",
        "attendance_percentage": 90.0,
        "attended_sessions": 9,
        "total_sessions": 10
      }
    ],
    "gpa": 16.5,
    "attendance_rate": 90.0,
    "active_period": "2026-I"
  }
}
```

#### `GET /api/v1/user`
- **Nombre de ruta:** `api.user`
- **Autenticación:** `auth:sanctum`, `active.user`
- **Propósito:** Retorna directamente el objeto `UserAccount` autenticado (sin relaciones ni datos móviles).

---

### 2.3 Módulo Estudiante

#### `POST /api/v1/student/carnet-photo`
- **Nombre de ruta:** `api.student.carnet.photo`
- **Controlador:** `StudentController@storeCarnetPhoto`
- **Autenticación:** `auth:sanctum`, `active.user` (requiere rol activo `Student`)
- **Body (`multipart/form-data`):**

| Campo | Tipo | Requerido | Reglas |
| :--- | :--- | :---: | :--- |
| `photo` | `file` | Sí | Imagen válida (`jpg`, `jpeg`, `png`), máx. `5120 KB` (`5 MB`) |
| `rotation` | `integer\|null` | No | Valores permitidos: `0`, `90`, `180`, `270` (default `0`) |

- **Respuesta `200 OK`:**
```json
{
  "message": "Fotografía del carnet guardada correctamente.",
  "profile_picture": "carnet_photos/12/foto.jpg",
  "photo_url": "http://127.0.0.1:8000/storage/carnet_photos/12/foto.jpg",
  "rotation": 0
}
```
- **Errores:** `401`, `403` (sin rol `Student`), `422` (formato o tamaño inválido).

#### `GET /api/v1/student/attendances`
- **Nombre de ruta:** `api.student.attendances`
- **Controlador:** `StudentAttendanceController@index` → `StudentDashboardService::getAttendanceOverview`
- **Autenticación:** `auth:sanctum`, `active.user`
- **Propósito:** Resumen global de asistencias y horas acumuladas por asignatura del estudiante autenticado (umbral de solvencia por defecto: `75.0%`).
- **Respuesta `200 OK`:** Objeto con `summary` (`global_percentage`, `attended_hours`, `total_hours`, `solvent_subjects`, `critical_absences`, etc.) y el detalle por asignatura (`enrollments`).

#### `GET /api/v1/student/sections/{sectionId}/attendance`
- **Nombre de ruta:** `api.student.section.attendance`
- **Servicio:** `StudentDashboardService::getSubjectAttendanceHistory`
- **Autenticación:** `auth:sanctum`, `active.user`
- **Parámetros Path:** `sectionId` (`integer`) — ID de la sección inscrita en el período activo.
- **Respuesta `200 OK`:**
```json
{
  "history": [
    {
      "id": 45,
      "date": "2026-11-25",
      "status": "Asistió",
      "status_raw": "Present",
      "color": "green",
      "method": "QR"
    }
  ]
}
```
- **Errores:** `403` (`"No tienes acceso a esta materia."` si el estudiante no está inscrito en `sectionId`).

---

### 2.4 Módulo Docente

#### `GET /api/v1/teacher/courses`
- **Nombre de ruta:** `api.teacher.courses`
- **Controlador:** `TeacherController@coursesApi`
- **Autenticación:** `auth:sanctum`, `active.user`
- **Propósito:** Retorna las secciones activas del docente en el período académico activo, con sus estudiantes inscritos, estadísticas de asistencia e historial por sesión. Si no existe período activo, retorna arrays vacíos.
- **Respuesta `200 OK`:**
```json
{
  "courses": [
    {
      "id": 4,
      "section": "01S-2610-D1",
      "name": "Matemática I",
      "subject_code": "MAT-101",
      "room": "Aula 12",
      "schedule": "Lun 08:00 - 10:00",
      "sessions_count": 3,
      "open_session_id": 15,
      "students_count": 25,
      "total_present": 65,
      "total_late": 5,
      "total_excused": 2,
      "total_absent": 3,
      "attendance_rate": 96.0,
      "students": [
        {
          "id": 12,
          "qr_token": "UNEFA-QR-V28123456",
          "name": "Carlos Pérez",
          "cedula": "V-28123456",
          "status": "asistente",
          "attendance_status": "Present",
          "registration_method": "QR",
          "observation": null,
          "recorded_at": "2026-12-03T08:05:12-04:00",
          "present_count": 3,
          "late_count": 0,
          "excused_count": 0,
          "absent_count": 0,
          "total_sessions": 3,
          "history": []
        }
      ]
    }
  ],
  "total_sessions": 3
}
```

#### `POST /api/v1/teacher/attendance`
- **Nombre de ruta:** `api.teacher.attendance.store`
- **Controlador:** `TeacherController@storeAttendanceApi`
- **Autenticación:** `auth:sanctum`, `active.user`
- **Propósito:** Registra o actualiza (`updateOrInsert` por `(session_id, student_id)`) la asistencia de un estudiante mediante código QR o registro manual. Si no hay sesión abierta para la fecha, crea automáticamente una `class_session` con estado `Open`.
- **Body (`application/json`):**

| Campo | Tipo | Requerido | Reglas de validación |
| :--- | :--- | :---: | :--- |
| `section_id` | `integer` | Sí | Sección activa asignada al docente en el período activo |
| `student_id` | `integer\|null` | Condicional | ID de `user_account` del estudiante (opcional si se envía `qr_code`) |
| `qr_code` | `string\|null` | Condicional | `max:150` (busca por `qr_token`, `username` o `id_number`) |
| `attendance_status` | `string` | Sí | `in:Present,Late,Absent,Excused` (si `registration_method = QR`, se fuerza `Present`) |
| `registration_method` | `string` | Sí | `in:QR,Manual` |
| `observation` | `string\|null` | No | `max:255` |
| `session_id` | `integer\|null` | No | ID específico de `class_session` |
| `session_date` | `string\|null` | No | Formato `Y-m-d` (default fecha actual) |
| `week_number` | `integer\|null` | No | `min:1`, `max:52` |

- **Respuesta `200 OK`:**
```json
{
  "ok": true,
  "session_id": 15,
  "session_date": "2026-12-03",
  "week_number": 8,
  "student_id": 12,
  "status": "Present",
  "recorded_at": "2026-12-03T08:05:12-04:00",
  "message": "Asistencia guardada en la base de datos."
}
```
- **Errores:** `404` (sección no asignada al docente o estudiante QR no identificado), `422` (sin período activo, estudiante no inscrito en la sección o error de validación).

---

### 2.5 Módulo Director

> Todos los endpoints de `/api/v1/director/*` verifican rol activo `Director` o `Super Administrator` mediante `DirectorDashboardService::hasAuthorizedDirectorRole()`, respondiendo `403` en caso contrario.

#### `GET /api/v1/director/dashboard`
- **Nombre de ruta:** `api.director.dashboard`
- **Controlador / Request:** `DirectorController@summary` + `DirectorDashboardRequest`
- **Query Params:** `period_id` (`integer`, opcional)
- **Respuesta `200 OK`:**
```json
{
  "director": {
    "nombre": "Nombre Director",
    "cedula": "V-12345678",
    "departamento": "Dirección General de Núcleo",
    "subtitulo": "Comando y Gestión Académica Institucional",
    "matricula": "DIR-1"
  },
  "periodo": {
    "id": 1,
    "nombre": "2026-I"
  },
  "metricas": {
    "matricula_total": 450,
    "estudiantes_registrados": 450,
    "profesores_activos": 32,
    "personal_activo": 40,
    "asistencia_general": "88.5%",
    "lecturas_qr": 124
  },
  "carreras": [],
  "coordinadores": []
}
```

#### `GET /api/v1/director/audit-logs`
- **Nombre de ruta:** `api.director.audit_logs`
- **Controlador:** `DirectorController@auditLogs`
- **Query Params:**
  - `action` (`string`, opcional): clave exacta de acción o `ALL`
  - `search` (`string`, opcional): búsqueda parcial por acción, etiqueta, detalle, IP, usuario, correo, nombre o cédula
  - `page` (`integer`, opcional, default `1`, mín. `1`)
  - `per_page` (`integer`, opcional, default `10`, mín. `5`, máx. `50`)
- **Respuesta `200 OK`:**
```json
{
  "logs": [
    {
      "id": 101,
      "user_id": 1,
      "actor": "Administrador Sistema",
      "cedula": "V-00000000",
      "action": "DIRECTOR_ASSIGN_COORDINATOR",
      "action_label": "Asignación de coordinador",
      "detail": "Ingeniería de Sistemas asignada a María López",
      "ip_address": "127.0.0.1",
      "created_at": "2026-12-03 10:15:00"
    }
  ],
  "actions": [
    {
      "value": "LOGIN_SUCCESS",
      "label": "Inicio de sesión (Web)"
    }
  ],
  "pagination": {
    "total": 101,
    "page": 1,
    "per_page": 10,
    "last_page": 11
  }
}
```

#### `POST /api/v1/director/coordinators`
- **Nombre de ruta:** `api.director.coordinators.store`
- **Controlador / Request:** `DirectorController@storeCoordinator` + `StoreCoordinatorRequest`
- **Body (`application/json`):**

| Campo | Tipo | Requerido | Reglas de validación |
| :--- | :--- | :---: | :--- |
| `id_type` | `string\|null` | No | `in:V,E,P` (default `V`) |
| `id_number` | `string` | Sí | Solo dígitos (`6` a `20` caracteres) |
| `first_name` | `string` | Sí | Solo letras Unicode y espacios, `max:50` |
| `middle_name` | `string\|null` | No | Solo letras Unicode y espacios, `max:50` |
| `last_name` | `string` | Sí | Solo letras Unicode y espacios, `max:50` |
| `second_last_name` | `string\|null` | No | Solo letras Unicode y espacios, `max:50` |
| `email` | `string` | Sí | Correo RFC válido, `max:100`, único |
| `password` | `string` | Sí | `8` a `16` caracteres (mayúscula, minúscula, dígito y símbolo `#$/&+/`) |
| `career_id` | `integer\|null` | No | `min:1` (carrera a asignar opcionalmente) |

- **Respuesta `201 Created`:**
```json
{
  "ok": true,
  "message": "Coordinador registrado correctamente.",
  "coordinator_id": 18
}
```
- **Errores:** `422` (`{"ok": false, "message": "..."}` o errores de validación).

#### `POST /api/v1/director/coordinators/{id}/activate` y `POST /api/v1/director/coordinators/{id}/deactivate`
- **Nombres de ruta:** `api.director.coordinators.activate` / `api.director.coordinators.deactivate`
- **Controlador:** `DirectorController@activateCoordinator` / `DirectorController@deactivateCoordinator`
- **Parámetros Path:** `id` (`integer`, numérico) — ID de `user_account` del coordinador.
- **Respuesta `200 OK`:** `{"ok": true, "message": "..."}`
- **Errores:** `422` (`{"ok": false, "message": "..."}`, por ejemplo si no existe o intenta desactivarse a sí mismo).

#### `POST /api/v1/director/careers`
- **Nombre de ruta:** `api.director.careers.store`
- **Controlador / Request:** `DirectorController@storeCareer` + `StoreCareerRequest`
- **Body (`application/json`):**

| Campo | Tipo | Requerido | Reglas de validación |
| :--- | :--- | :---: | :--- |
| `career_code` | `string` | Sí | `max:20` (normalizado a mayúsculas, único) |
| `career_name` | `string` | Sí | `max:120` |
| `coordinator_id` | `integer\|null` | No | `min:1` (debe ser un coordinador activo) |

- **Respuesta `201 Created`:**
```json
{
  "ok": true,
  "message": "Carrera registrada correctamente.",
  "career": {
    "id": 5,
    "codigo": "ET",
    "nombre": "Ingeniería en Telecomunicaciones",
    "coordinador_id": 18
  }
}
```

#### `POST /api/v1/director/careers/assign-coordinator`
- **Nombre de ruta:** `api.director.careers.assign_coordinator`
- **Controlador / Request:** `DirectorController@assignCoordinatorApi` + `AssignCoordinatorRequest`
- **Body (`application/json`):**

| Campo | Tipo | Requerido | Reglas de validación |
| :--- | :--- | :---: | :--- |
| `career_id` | `integer` | Sí | `min:1` |
| `coordinator_id` | `integer\|null` | No | `min:1`; si es `null`, remueve al coordinador asignado de la carrera |

- **Respuesta `200 OK`:** `{"ok": true, "message": "Coordinador asignado correctamente a la carrera."}`

---

## 3. Endpoints Planificados (Pendientes de Implementación)

Según [EspecificacionRequerimientos.md](../Requerimientos/EspecificacionRequerimientos.md) y [ManualTecnicoSistema.md](../Manuales/Sistema/ManualTecnicoSistema.md), los siguientes contratos están definidos para completar la cobertura móvil/API:

| Método | Endpoint | Propósito y Contrato Esperado |
| :---: | :--- | :--- |
| `POST` | `/api/v1/auth/verify-2fa` | Valida el código OTP de 6 dígitos (vigencia 10 min en `verification_code`) para el rol `Director` antes de emitir el token Sanctum definitivo. |
| `POST` | `/api/v1/auth/register` | Registro convencional vía API móvil (equivalente a `POST /registro` web): datos civiles, carrera, preguntas de seguridad (`4` a `16` caracteres) y generación inmediata de `user_account.qr_token` permanente. |
| `PUT` | `/api/v1/users/security-pin` | Actualización de la Clave Secundaria Única (`security_pin_hash`) del `Director` (o restablecimiento por `Super Administrator`). |
| `GET` | `/api/v1/credentials/my-cards` | Listado de credenciales/carnets independientes por cada rol activo del usuario en `user_role` (`credential_number`, `credential_issued_at`, `credential_expires_at`, `qr_token` único). |
| `GET` | `/api/v1/student/id-card` | Datos estructurados del carnet digital CR80 del estudiante (foto oficial, carrera, semestre, estado de arrastre y `qr_token`). |
| `GET` | `/api/v1/reports/attendance-pdf` | Emisión y descarga del Acta Oficial de Asistencia por sección o período en formato PDF institucional. |

---

## 4. Hallazgos de Integración y Recomendaciones

1. **Sincronización `Backend` → `develop`:** La rama `develop` solo expone 5 endpoints en `routes/api.php`, mientras `Backend` ya implementa los 19 endpoints documentados en la Sección 2. Se debe fusionar `Backend` en `develop` para habilitar `UnefaApp`.
2. **Aislamiento de roles en `routes/api.php`:** Los endpoints `/api/v1/teacher/*` actualmente validan únicamente sesión activa (`auth:sanctum`, `active.user`), sin middleware `role:Teacher,Super Administrator` explícito en el archivo de rutas (a diferencia de `routes/web.php`). Se recomienda agregar el middleware `role` correspondiente en las rutas de `student`, `teacher` y `director` para reforzar el principio de mínimo privilegio.
3. **Resolución de `RegisterController`:** Para exponer `POST /api/v1/auth/register`, se debe resolver primero la dependencia `App\Services\SecurityTokenService` inyectada en `RegisterController`.
4. **Endpoint llamado por `UnefaApp` no registrado en `routes/api.php` (`Backend`):** En `Backend:UnefaApp/src/services/attendance.ts` (`createClassSession`) la app móvil invoca `POST /api/v1/teacher/sessions` (`{ section_id, session_date, week_number }`), pero dicha ruta aún no está declarada en `Backend:routes/api.php` ni en `TeacherController` (actualmente `POST /api/v1/teacher/attendance` auto-crea la sesión si no existe).
5. **Estado de `origin/Frontend`:** La rama `Frontend` aún no contiene `UnefaApp/src/services/` ni llamadas a `/api/v1` (esas integraciones están en `develop` y `Backend`).
