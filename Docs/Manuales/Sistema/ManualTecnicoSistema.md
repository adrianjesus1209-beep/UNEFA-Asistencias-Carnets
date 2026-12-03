# Manual Técnico del Sistema
## Sistema Unificado de Control de Asistencias y Carnetización Digital — UNEFA

> [!NOTE]
> **Sección Técnica para Desarrolladores.**
> - **Ramas auditadas:**
>   - `Backend`
>   - `Frontend`
>   - `Documentacion`
>   - `Database`
> - **Fuente de versiones oficiales:** Archivos de manifiesto y bloqueo (`composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `pnpm-lock.yaml`).

---

## 1. Resumen del Sistema y Stack Tecnológico Oficial

### 1.1 Propósito Técnico
El **Sistema Unificado de Control de Asistencias y Carnetización Digital (SIA-UNEFA)** es una plataforma institucional multi-cliente orientada a gestionar la matrícula académica, la emisión de credenciales digitales/imprimibles (formato CR80) con código QR único y permanente (`user_account.qr_token`), el registro de asistencias presenciales en aula, la emisión de actas oficiales en PDF y la trazabilidad forense de operaciones por rol jerárquico.

### 1.2 Gobernanza de Ramas del Repositorio
Según la política registrada en `origin/Documentacion:README.md`:

| Rama | Propósito | Alcance Técnico Principal |
| :--- | :--- | :--- |
| `main` | Producción estable | Versiones aprobadas por el Líder General. Rama protegida. |
| `develop` | Integración general | Convergencia de avances revisados de todos los departamentos. |
| `Backend` | Departamento de Backend | Aplicación Laravel 12 completa (Controllers, Services, DAOs, Models, Migrations, Tests, Sanctum API). |
| `Frontend` | Departamento de Frontend | Portal web `UnefaWeb` (vistas Blade + Tailwind + motor `preview.php`) y app móvil `UnefaApp` (Expo React Native). |
| `Database` | Departamento de Base de Datos | Modelo entidad-relación (DER), esquema SQL maestro y normalización 3FN. |
| `Documentacion` | Departamento de Documentación | Diccionario de base de datos, especificación de requerimientos y manuales de casos de uso. |

---

### 1.3 Stack Tecnológico Oficial (Verificado en Archivos de Dependencias)

> [!IMPORTANT]
> Todas las versiones listadas a continuación provienen directamente de los archivos de manifiesto y lockfiles del repositorio. Se reportan tanto la **restricción declarada** como la **versión exacta bloqueada** en los lockfiles.

#### A. Backend Principal (`origin/Backend` — `composer.json`, `composer.lock`, `package.json`)

| Categoría | Paquete / Tecnología | Versión Declarada | Versión Exacta (Lock) | Rol en el Sistema |
| :--- | :--- | :--- | :--- | :--- |
| **Lenguaje Servidor** | PHP | `^8.3` | `>= 8.3` | Runtime de servidor |
| **Framework Web / API** | `laravel/framework` | `^12.0` | `v12.72.0` | Core MVC, ORM Eloquent, Routing, Migraciones, Auth |
| **Autenticación API** | `laravel/sanctum` | `^4.0` | `v4.5.0` | Tokens Bearer para `UnefaApp` y API stateful |
| **REPL / Consola** | `laravel/tinker` | `^2.10.1` | `v2.11.1` | Depuración interactiva Artisan |
| **Bundler Frontend (Backend)** | `vite` | `^7.0.7` | `[Sin lock en Backend]` | Compilación de assets en rama `Backend` |
| **Plugin Vite Laravel** | `laravel-vite-plugin` | `^2.0.0` | `[Sin lock en Backend]` | Integración Blade ↔ Vite (`vite.config.js`) |
| **CSS (Backend)** | `tailwindcss` + `@tailwindcss/vite` | `^4.0.0` | `[Sin lock en Backend]` | Estilos compilados vía Vite en `Backend` |
| **Cliente HTTP JS** | `axios` | `^1.11.0` | `[Sin lock en Backend]` | Peticiones XHR en `resources/js/bootstrap.js` |
| **Orquestación Dev** | `concurrently` | `^9.0.1` | `[Sin lock en Backend]` | Ejecución paralela de `serve`, `queue`, `pail` y `vite` |
| **Testing** | `phpunit/phpunit` | `^11.5.50` | `11.5.58` | Suite de pruebas unitarias y funcionales (`Feature`) |
| **Mocks / Datos Prueba** | `mockery/mockery` / `fakerphp/faker` | `^1.6` / `^1.23` | `1.6.15` / `v1.24.1` | Dobles de prueba y generación de datos |
| **Calidad / Logs / Contenedor** | `laravel/pint`, `laravel/pail`, `laravel/sail`, `nunomaduro/collision` | `^1.24`, `^1.2.2`, `^1.41`, `^8.6` | `v1.30.4`, `v1.3.0`, `v1.70.0`, `v8.9.6` | Formato PSR-12, logs en vivo, Docker dev y trazas CLI |

#### B. Portal Web Independiente (`Frontend/UnefaWeb` — `package.json`, `package-lock.json`, `tools/preview/composer.*`)

| Categoría | Paquete / Tecnología | Versión Declarada | Versión Exacta (Lock) | Rol en el Sistema |
| :--- | :--- | :--- | :--- | :--- |
| **Estilos CSS** | `tailwindcss` | `^3.4.19` | `3.4.19` | Compilación CLI hacia `public/css/app.css` (sin CDN) |
| **Compilador Blade (Preview)** | `illuminate/view` | `^12.0` | `v12.73.0` | Renderizado real de `.blade.php` sin Laravel completo (`preview.php`) |
| **Runtime Preview** | PHP | `>=8.3` | `>= 8.3` | Servidor embebido (`php -S 127.0.0.1:8099 preview.php`) |
| **Interactividad Cliente** | Vanilla JavaScript (ES) | N/A | N/A | Módulos `app.js`, `landing.js`, `login.js`, `registro.js`, `dashboard.js` |

#### C. Aplicación Móvil y Web Universal (`Frontend/UnefaApp` — `package.json`, `pnpm-lock.yaml`)

| Categoría | Paquete / Tecnología | Versión Declarada | Versión Exacta (`pnpm-lock.yaml`) | Rol en el Sistema |
| :--- | :--- | :--- | :--- | :--- |
| **Gestor de Paquetes** | `pnpm` | Lock v9.0 | `lockfileVersion: '9.0'` | Gestión determinística de dependencias |
| **Framework Móvil** | `expo` | `~58.0.22` | `58.0.22` | Plataforma SDK 58 (Android, iOS y Web) |
| **Enrutamiento** | `expo-router` | `~58.0.29` | `58.0.29` | Navegación basada en archivos (`src/app/`) y `typedRoutes` |
| **Core UI** | `react` / `react-dom` | `19.3.0` | `19.3.0` | Librería de interfaz (con `reactCompiler: true`) |
| **Runtime Nativo / Web** | `react-native` / `react-native-web` | `0.88.1` / `~0.21.4` | `0.88.1` / `0.21.4` | Componentes nativos y compilación web (`output: "server"`) |
| **Estilos Utility-First** | `nativewind` / `tailwindcss` | `^4.2.7` / `^3.4.19` | `4.2.7` / `3.4.19` | Clases Tailwind en React Native (`global.css`) |
| **Animaciones y Gestos** | `react-native-reanimated`, `react-native-worklets`, `react-native-gesture-handler` | `4.7.1`, `0.13.0`, `~3.3.0` | `4.7.1`, `0.13.0`, `3.3.0` | Transiciones fluidas y gestos nativos |
| **Navegación y Safe Area** | `react-native-screens`, `react-native-safe-area-context` | `~4.30.1`, `~5.10.1` | `4.30.1`, `5.10.1` | Pantallas nativas y márgenes seguros |
| **UI, Imágenes e Iconos** | `@expo/ui`, `expo-image`, `lucide-react-native`, `react-native-svg` | `~58.0.26`, `~58.0.18`, `^1.68.0`, `15.16.0` | `58.0.26`, `58.0.18`, `1.68.0`, `15.16.0` | Primitivas UI, carga cacheada de imágenes y vectores SVG |
| **Módulos Expo Base** | `expo-constants`, `expo-device`, `expo-font`, `expo-glass-effect`, `expo-linking`, `expo-splash-screen`, `expo-status-bar`, `expo-symbols`, `expo-system-ui`, `expo-web-browser` | `~58.0.x` | `58.0.4` – `58.0.15` | Capacidades de dispositivo, enlaces profundos y splash screen |
| **Tipado y Linting** | `typescript`, `@types/react`, `eslint`, `eslint-config-expo` | `~6.0.3`, `~19.3.0`, `^9.39.5`, `~58.0.4` | `6.0.3`, `19.3.0`, `9.39.5`, `58.0.4` | Chequeo estático estricto y análisis de código |

#### D. Persistencia y Base de Datos (`origin/Backend/database/` y `origin/Documentacion`)

| Categoría | Motor / Herramienta | Versión / Estándar | Uso |
| :--- | :--- | :--- | :--- |
| **RDBMS Producción / Dev** | MySQL / MariaDB | MySQL `8.0+` / MariaDB `10.4+` | Esquema relacional en 3FN (22 tablas de dominio + 4 tablas de infraestructura Laravel) |
| **RDBMS Testing** | SQLite | En memoria (`:memory:`) | Ejecución rápida y aislada de `PHPUnit` (`phpunit.xml`) |
| **Aprovisionamiento** | Laravel Migrations & Seeders + `database/schema.sql` | Laravel 12 Schema Builder | 9 migraciones totales + `UnefaInitialDataSeeder` idempotente |

---

## 2. Arquitectura del Sistema

### 2.1 Diseño Arquitectónico por Capas
El backend implementa un **monolito modular en capas con Patrón DAO (Data Access Object) y Capa de Servicios**, desacoplando los controladores HTTP de la persistencia Eloquent mediante **inyección de dependencias por contrato (interfaces)** registradas en `AppServiceProvider`:

1. **Capa de Presentación (Clientes Duales):**
   - **Portal Web (`UnefaWeb` / vistas Blade):** Renderizado del lado del servidor con Blade y Tailwind CSS, autenticación basada en cookies/sesión (`guard: web`) y protección CSRF.
   - **App Móvil (`UnefaApp`):** Cliente Expo React Native desacoplado que consume `routes/api.php` (`/api/v1/*`) mediante **Laravel Sanctum** (`Authorization: Bearer <token>`).
2. **Capa de Entrada HTTP (`Middleware` y `FormRequests`):**
   - `EnsureUserIsActive` (`active.user`): verifica que `user_account.status` sea activo (`Approved` / `Active`) en cada petición; si no, revoca token Sanctum o cierra sesión web.
   - `EnsureRole` (`role:...`): aplica control de acceso basado en el rol principal activo de mayor jerarquía (`orderBy('hierarchy_level')`).
   - `FormRequests` dedicados por módulo: sanean entradas (`Sanitizer`, `StudentInputSanitizer`) y validan reglas estrictas antes de invocar al controlador.
3. **Capa de Controladores (`app/Http/Controllers`):** Controladores delgados (algunos invocables `__invoke` como `LoginController`, `LogoutController`, `RegisterController`) que orquestan la respuesta HTML o JSON según `$request->is('api/*') || $request->expectsJson()`.
4. **Capa de Servicios (`app/Services`):** Concentra lógica de negocio compleja (`AuthService`, `StudentDashboardService`, `DirectorDashboardService`), control de tasa (`RateLimiter` + `FailedAttemptDAO`), emisión/revocación de tokens Sanctum y registro de auditoría.
5. **Capa de Acceso a Datos (`app/DAO` + `app/DAO/Contracts`):** 13 interfaces vinculadas a 13 implementaciones concretas en `AppServiceProvider`, aislando consultas SQL/Eloquent sobre los 13 modelos en `app/Models`.
6. **Capa de Persistencia:** Base de datos relacional normalizada en 3FN (MySQL/MariaDB) y sistema de archivos local (`storage/app/`) para documentos, fotografías y respaldos.

### 2.2 Diagrama de Arquitectura

```mermaid
flowchart TD
    subgraph Clientes ["Capa de Presentacion (Rama Frontend)"]
        WEB["UnefaWeb - Portal Blade y Tailwind CSS 3.4.19"]
        APP["UnefaApp - Expo 58.0.22 / React Native 0.88.1"]
    end

    subgraph Entrada ["Capa HTTP y Seguridad (Laravel 12.72.0)"]
        WEB_R["routes/web.php - Guard web (Sesiones + CSRF)"]
        API_R["routes/api.php - Guard sanctum 4.5.0 (Bearer Token)"]
        MW["Middleware: auth, active.user, role, guest"]
        REQ["FormRequests + Sanitizer / StudentInputSanitizer"]
    end

    subgraph Aplicacion ["Capa de Aplicacion (Rama Backend)"]
        CTRL["Controllers (Login, Logout, Register, Student, Teacher, Coordinator, Director)"]
        SVC["Services (AuthService, StudentDashboardService, DirectorDashboardService)"]
        DAO["Capa DAO: 13 Interfaces -> 13 DAOs (AppServiceProvider)"]
        MOD["13 Modelos Eloquent (UserAccount, Profile, Section, Attendance, etc.)"]
    end

    subgraph Persistencia ["Capa de Persistencia"]
        DB["MySQL 8.0+ / MariaDB 10.4+ (22 tablas dominio + 4 infra Laravel)"]
        FS["Storage Local (Recaudos, Fotos, Backups SQL)"]
    end

    WEB --> WEB_R
    APP --> API_R
    WEB_R --> MW
    API_R --> MW
    MW --> REQ
    REQ --> CTRL
    CTRL --> SVC
    CTRL --> DAO
    SVC --> DAO
    DAO --> MOD
    MOD --> DB
    SVC --> FS
```

---

## 3. Estructura de Módulos y Componentes

### 3.1 Desglose del Backend (`origin/Backend`)

| Capa / Carpeta | Archivos Implementados | Responsabilidad Técnica |
| :--- | :--- | :--- |
| **Controladores** (`app/Http/Controllers/`) | `LoginController`, `LogoutController`, `RegisterController`, `StudentController`, `TeacherController`, `CoordinatorController`, `DirectorController` | Atención de rutas web y API v1, delegación a servicios/DAOs y retorno de vistas Blade o respuestas JSON. |
| **Middleware** (`app/Http/Middleware/`) | `EnsureUserIsActive` (`active.user`), `EnsureRole` (`role`) | Validación continua de estado de cuenta y autorización jerárquica RBAC (respuestas 401/403 JSON en API o redirección/abort en web). |
| **FormRequests** (`app/Http/Requests/`) | `LoginRequest`, `RegisterRequest`, `Student/StudentDashboardRequest`, `Student/StoreJustificationRequest`, `Student/UpdateStudentProfileRequest`, `Teacher/TeacherDashboardRequest`, `Coordinator/CoordinatorDashboardRequest`, `Director/DirectorDashboardRequest`, `Director/AssignCoordinatorRequest` | Sanitización previa (`prepareForValidation`), autorización por rol y validación declarativa con mensajes centralizados. |
| **Servicios** (`app/Services/`) | `AuthService`, `Student/StudentDashboardService`, `Student/StudentInputSanitizer`, `Director/DirectorDashboardService` | Lógica de login/rate-limit/Sanctum, agregación de métricas estudiantiles/directivas, carga de justificativos y asignación de coordinadores. |
| **Soporte** (`app/Support/`) | `AuthMessages`, `Sanitizer` | Catálogo centralizado de mensajes de error/estado y limpieza contra XSS (`strip_tags`, `htmlspecialchars`, regex de cédula y solo letras). |
| **DAOs y Contratos** (`app/DAO/` y `app/DAO/Contracts/`) | **Base (5):** `UserAccountDAO`, `ProfileDAO`, `RoleDAO`, `AuditLogDAO`, `FailedAttemptDAO`. **Dominio (8):** `CareerDAO`, `SubjectDAO`, `AcademicPeriodDAO`, `SectionDAO`, `SectionEnrollmentDAO`, `TeacherSubjectDAO`, `ClassSessionDAO`, `AttendanceDAO` | Encapsulamiento de todas las consultas y mutaciones sobre base de datos, enlazados vía `AppServiceProvider::register()`. |
| **Modelos Eloquent** (`app/Models/`) | `UserAccount` (modelo `Authenticatable` principal con `HasApiTokens`), `Profile`, `SystemRole`, `Career`, `Subject`, `AcademicPeriod`, `Section`, `SectionEnrollment`, `ClassSession`, `Attendance`, `AuditLog`, `FailedAttempt`, `User` (stub base Laravel) | Mapeo relacional de tablas, casts de fechas, ocultamiento de hashes (`$hidden`) y relaciones Eloquent. |

### 3.2 Desglose del Frontend Web (`Frontend/UnefaWeb`)

- **Router y Preview:** `routes/web.php` define `/`, `/landing`, `/login`, `/registro` y el dashboard unificado `/dashboard/{rol?}/{seccion?}` (`estudiante`, `profesor`, `coordinador`, `director`). `preview.php` + `tools/preview/bootstrap.php` compilan las vistas Blade con `illuminate/view v12.73.0` sin levantar Laravel completo.
- **Layouts y Parciales:** `layouts/public.blade.php`, `layouts/dashboard.blade.php`, `partials/{header,footer,icon}.blade.php` y 8 componentes en `partials/dashboard/` (`sidebar`, `breadcrumbs`, `page-header`, `kpi-card`, `status-badge`, `carnet-card`, `qr-svg`, `en-construccion`).
- **Vistas Implementadas por Rol:**
  - **Públicas / Auth (3):** `landing/index`, `auth/login` (pestañas `Estudiantes` / `Personal`), `auth/registro` (wizard 2 pasos).
  - **Estudiante (7 secciones):** `inicio`, `carnet`, `carnet-foto`, `escaner`, `horario`, `asistencia`, `seguridad`.
  - **Profesor (7 secciones):** `inicio`, `sesion-activa`, `escaner-mod-b`, `carga`, `actas`, `carnet`, `seguridad`.
  - **Coordinador (1 sección):** `coordinador/inicio.blade.php` (gestión de período, docentes, sesiones, asistencia docente y actas).
  - **Director:** Estructura base en `dashboard/index.blade.php` (secciones detalladas pendientes en `Frontend`; en `Backend` existe `resources/views/dashboard/director.blade.php` conectada a `DirectorController`).

### 3.3 Desglose de la App Móvil (`Frontend/UnefaApp`)

- **Rutas Expo Router (`src/app/`):** `_layout.tsx` (Stack raíz + `AppThemeProvider`), `index.tsx` y `explore.tsx` (redirección a `/landing`), `landing.tsx`, `login.tsx`, `registro.tsx`, `dashboard.tsx` (orquestador multi-rol con navegación inferior diferenciada) y `actas.tsx`.
- **Componentes de Dashboard (`src/components/dashboard/`):** `EstudianteDashboard`, `EstudianteAsistenciaView`, `ProfesorDashboard`, `CoordinadorDashboard`, `CoordinadorGestionView` (alta de profesores y gestión), `SupervisionBarChart`, `DirectorDashboard`, `CarnetFotoView`, `PerfilView`, `SessionBanner`, `MetricsGrid`, `RoleSelectorCard`.
- **Constantes y Datos (`src/constants/`):** `theme.ts` (tokens institucionales), `data.ts`, `attendance.ts`, `coordinator.ts`.

### 3.4 Estructura Consolidada de Directorios

```text
UNEFA-Asistencias-Carnets/
├── app/                              # [Rama Backend] Codigo fuente Laravel 12
│   ├── DAO/                          # 13 implementaciones DAO + Contracts/ (13 interfaces)
│   ├── Http/
│   │   ├── Controllers/              # 7 controladores (Auth + 4 dashboards por rol)
│   │   ├── Middleware/               # EnsureRole, EnsureUserIsActive
│   │   └── Requests/                 # 9 FormRequests (Auth, Student, Teacher, Coordinator, Director)
│   ├── Models/                       # 13 modelos Eloquent (UserAccount = Authenticatable)
│   ├── Providers/                    # AppServiceProvider (bindings de los 13 DAOs)
│   ├── Services/                     # AuthService, Student/*, Director/*
│   └── Support/                      # AuthMessages, Sanitizer
├── bootstrap/                        # app.php (rutas, middleware aliases, redirecciones por rol, JSON exceptions)
├── config/                           # auth.php (UserAccount + sanctum), sanctum.php, session.php, database.php
├── database/
│   ├── migrations/                   # 5 migraciones dominio UNEFA + 4 infra Laravel/Sanctum
│   ├── seeders/                      # DatabaseSeeder, UnefaInitialDataSeeder
│   └── schema.sql                    # Volcado DDL/DML consolidado
├── routes/                           # web.php, api.php (/api/v1/*), console.php
├── tests/                            # Feature/StudentDashboardTest.php, Unit/
├── UnefaWeb/                         # [Rama Frontend] Vistas Blade actualizadas + preview.php + Tailwind 3.4.19
├── UnefaApp/                         # [Rama Frontend] App Expo 58 / RN 0.88.1 / NativeWind 4.2.7
└── Docs/                             # [Rama Documentacion] Base de datos, Requerimientos, Caso de uso
```

---

## 4. Modelo de Datos

### 4.1 Organización de Tablas (22 Tablas de Dominio en 3FN + 4 de Infraestructura)

| Migración | Módulo | Tablas Creadas |
| :--- | :--- | :--- |
| `0001_01_01_000000..000002` + `2026_11_24_100807` | Infraestructura Laravel y Sanctum | `users`, `password_reset_tokens`, `sessions`, `cache`, `jobs`, `personal_access_tokens` |
| `2026_11_20_000001` | 1. Seguridad, Roles y Autenticación (10) | `system_role`, `permission`, `role_permission`, `profile`, `user_account`, `user_role`, `security_question`, `user_security_answer`, `verification_code`, `document_registration` |
| `2026_11_20_000002` | 2. Académico, Pensum y Calendario (5) | `career`, `subject`, `course_prerequisite`, `academic_period`, `calendar_event` |
| `2026_11_20_000003` | 3. Secciones, Docentes e Inscripciones (3) | `teacher_subject`, `section`, `section_enrollment` |
| `2026_11_20_000004` | 4. Sesiones y Control de Asistencias (2) | `class_session`, `attendance` |
| `2026_11_20_000005` | 5. Auditoría y Seguridad Perimetral (2) | `audit_log`, `failed_attempt` |

**Directrices estructurales clave (v2.1.0):**
- **`user_account.qr_token` (`VARCHAR(128) UNIQUE`):** Token QR único y permanente por persona para toda su trayectoria en la UNEFA (sin tablas de QR temporal).
- **`user_role`:** Permite **múltiples roles activos simultáneos** por usuario, almacenando credenciales independientes por rol (`credential_number UNIQUE`, `credential_issued_at`, `credential_expires_at`).
- **Control de arrastre:** `profile.has_dragged_subjects` (`idx_profile_semester`) + `section_enrollment.is_dragged` (`idx_enrollment_dragged`) bloquean el avance de semestre cuando hay asignaturas reprobadas.
- **No duplicidad de asistencia:** Restricción compuesta `uniq_session_student (session_id, student_id)` en `attendance`.
- **Integridad referencial:** 28 claves foráneas (`RESTRICT` en `user_role.role_id` para proteger históricos de carnets).

### 4.2 Diagrama Entidad-Relación

```mermaid
erDiagram
    system_role ||--o{ role_permission : "contiene"
    permission ||--o{ role_permission : "otorga"
    system_role ||--o{ user_role : "asigna"

    profile ||--o| user_account : "autentica"
    career ||--o{ profile : "adscribe"

    user_account ||--o{ user_role : "posee roles y carnets"
    user_account ||--o{ user_security_answer : "responde"
    security_question ||--o{ user_security_answer : "formula"
    user_account ||--o{ verification_code : "recibe OTP"
    user_account ||--o{ document_registration : "consigna documentos"
    user_account ||--o{ audit_log : "registra auditoria"
    user_account ||--o{ personal_access_tokens : "emite tokens Sanctum"

    career ||--o{ subject : "define pensum"
    subject ||--o{ course_prerequisite : "exige prelacion"
    academic_period ||--o{ calendar_event : "planifica hitos"
    academic_period ||--o{ section : "oferta"
    subject ||--o{ section : "crea secciones"
    user_account ||--o{ teacher_subject : "habilitado"
    subject ||--o{ teacher_subject : "asignada"
    user_account ||--o{ section : "dicta"

    section ||--o{ section_enrollment : "matricula"
    user_account ||--o{ section_enrollment : "inscribe"
    academic_period ||--o{ section_enrollment : "corresponde"

    section ||--o{ class_session : "abre sesiones"
    user_account ||--o{ class_session : "apertura"
    class_session ||--o{ attendance : "registra asistencia"
    user_account ||--o{ attendance : "asiste"
```

### 4.3 Reglas de Negocio Delegadas al Backend (`RNB-01` a `RNB-05`)

| Código | Regla | Mecanismo Técnico Esperado |
| :--- | :--- | :--- |
| **RNB-01** | Sincronización de `section_enrollment.is_dragged` con `profile.has_dragged_subjects`. | Observer Eloquent (`SectionEnrollmentObserver`). |
| **RNB-02** | Bloqueo de inscripción a semestres superiores si `has_dragged_subjects = true` y validación de `course_prerequisite`. | `EnrollmentStoreRequest` + `EnrollmentService` en `DB::transaction`. |
| **RNB-03** | No solapamiento de aula física (`classroom`) ni docente (`teacher_id`) por día y rango horario. | Validación de intervalos (`start_time < ? AND end_time > ?`) en servicio de coordinación. |
| **RNB-04** | Escaneo válido solo con `class_session.status = 'Open'`; clasificación automática `Present` vs. `Late` según `tolerance_minutes`. | `AttendanceController` con bloqueo pesimista `lockForUpdate()`. |
| **RNB-05** | Exclusión automática de registros inactivos en consultas operativas preservando auditoría. | Global Scopes de Eloquent (`withoutGlobalScope()` en reportes/auditoría). |

---

## 5. Interfaces, Rutas, APIs y Flujos Críticos

### 5.1 Rutas Web Implementadas (`origin/Backend:routes/web.php`)

| Método | Ruta | Nombre de Ruta | Controlador / Acción | Middleware |
| :---: | :--- | :--- | :--- | :--- |
| `GET` | `/` | `landing` | Closure → `view('landing.index')` | Público |
| `GET` | `/login` | `login` | Closure → `view('auth.login')` | `guest` |
| `POST` | `/login` | `login.post` | `LoginController::__invoke` | `guest` |
| `GET` | `/registro` | `registro` | Closure → `view('auth.registro')` | `guest` |
| `POST` | `/registro` | `registro.post` | `RegisterController::__invoke` | `guest` |
| `POST` | `/logout` | `logout` | `LogoutController::__invoke` | `auth`, `active.user` |
| `GET` | `/dashboard/estudiante` | `dashboard.estudiante` | `StudentController@index` | `auth`, `active.user`, `role:Student,Super Administrator` |
| `POST` | `/dashboard/estudiante/justificativos` | `dashboard.estudiante.justificativos.store` | `StudentController@storeJustification` | `auth`, `active.user`, `role:Student,Super Administrator` |
| `GET` | `/dashboard/profesor` | `dashboard.profesor` | `TeacherController@index` | `auth`, `active.user`, `role:Teacher,Super Administrator` |
| `GET` | `/dashboard/coordinador` | `dashboard.coordinador` | `CoordinatorController@index` | `auth`, `active.user`, `role:Academic Coordinator,Super Administrator` |
| `GET` | `/dashboard/director` | `dashboard.director` | `DirectorController@index` | `auth`, `active.user`, `role:Director,Super Administrator` |
| `POST` | `/dashboard/director/coordinadores` | `dashboard.director.coordinadores.assign` | `DirectorController@assignCoordinator` | `auth`, `active.user`, `role:Director,Super Administrator` |
| `GET` | `/up` | — | Health check integrado (`bootstrap/app.php`) | Público |

### 5.2 Endpoints API REST v1 Implementados (`origin/Backend:routes/api.php`)

| Método | Endpoint | Nombre | Descripción | Autenticación |
| :---: | :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/health` | `api.health.public` | Health check público (`ok`, `time`, `version: 1.0.0`). | Pública |
| `POST` | `/api/v1/auth/login` | `api.login` | Valida credenciales (`login` o `nacionalidad`+`cedula`, `password`, `device_name`) y emite token Bearer Sanctum (TTL 12 h). | Pública (Rate limit 5 intentos / 15 min) |
| `POST` | `/api/v1/auth/logout` | `api.logout` | Revoca el token Sanctum actual y registra `API_LOGOUT` en `audit_log`. | `auth:sanctum`, `active.user` |
| `POST` | `/api/v1/auth/change-password` | `api.auth.change_password` | Actualiza la contraseña verificando `current_password` (`PasswordController@update`). | `auth:sanctum`, `active.user` |
| `GET` | `/api/v1/me` | `api.me` | Retorna usuario autenticado, `profile.career`, roles activos y datos móviles si tiene rol `Student`. | `auth:sanctum`, `active.user` |
| `GET` | `/api/v1/user` | `api.user` | Retorna el modelo `UserAccount` autenticado (campos ocultos protegidos). | `auth:sanctum`, `active.user` |
| `GET` | `/api/v1/ping` | `api.ping` | Verificación de salud y validez del token Sanctum. | `auth:sanctum`, `active.user` |
| `POST` | `/api/v1/student/carnet-photo` | `api.student.carnet.photo` | Subida y rotación de foto de carnet (`StudentController@storeCarnetPhoto`). | `auth:sanctum`, `active.user` |
| `GET` | `/api/v1/student/attendances` | `api.student.attendances` | Resumen de asistencias del estudiante (`StudentAttendanceController@index`). | `auth:sanctum`, `active.user` |
| `GET` | `/api/v1/student/sections/{sectionId}/attendance` | `api.student.section.attendance` | Historial de asistencia por sección (`StudentDashboardService`). | `auth:sanctum`, `active.user` |
| `GET` | `/api/v1/teacher/courses` | `api.teacher.courses` | Secciones del docente en el período activo, inscritos y sesiones (`TeacherController@coursesApi`). | `auth:sanctum`, `active.user` |
| `POST` | `/api/v1/teacher/attendance` | `api.teacher.attendance.store` | Registro de asistencia `QR` o `Manual` en sesión abierta/autoabierta (`TeacherController@storeAttendanceApi`). | `auth:sanctum`, `active.user` |
| `GET` | `/api/v1/director/dashboard` | `api.director.dashboard` | Métricas globales, carreras y accesos QR (`DirectorController@summary`). | `auth:sanctum`, `active.user` |
| `GET` | `/api/v1/director/audit-logs` | `api.director.audit_logs` | Consulta paginada y filtrada de `audit_log` (`DirectorController@auditLogs`). | `auth:sanctum`, `active.user` |
| `POST` | `/api/v1/director/coordinators` | `api.director.coordinators.store` | Alta de coordinador (`DirectorController@storeCoordinator`). | `auth:sanctum`, `active.user` |
| `POST` | `/api/v1/director/coordinators/{id}/activate` | `api.director.coordinators.activate` | Activación de coordinador (`DirectorController@activateCoordinator`). | `auth:sanctum`, `active.user` |
| `POST` | `/api/v1/director/coordinators/{id}/deactivate` | `api.director.coordinators.deactivate` | Desactivación de coordinador (`DirectorController@deactivateCoordinator`). | `auth:sanctum`, `active.user` |
| `POST` | `/api/v1/director/careers` | `api.director.careers.store` | Creación de carrera (`DirectorController@storeCareer`). | `auth:sanctum`, `active.user` |
| `POST` | `/api/v1/director/careers/assign-coordinator` | `api.director.careers.assign_coordinator` | Asignar o remover coordinador de carrera (`DirectorController@assignCoordinatorApi`). | `auth:sanctum`, `active.user` |

### 5.3 Endpoints Planificados en Requerimientos (Pendientes de Implementación en `routes/api.php`)

| Método | Endpoint Especificado | Propósito | Estado en `origin/Backend` |
| :---: | :--- | :--- | :---: |
| `POST` | `/api/v1/auth/verify-2fa` | Validación de código OTP de 6 dígitos (Director) contra `verification_code`. | Pendiente |
| `POST` | `/api/v1/auth/register` | Registro de cuenta vía API móvil asignando `qr_token` permanente. | Pendiente (existe vía web) |
| `PUT` | `/api/v1/users/security-pin` | Gestión/reseteo de `security_pin_hash` del Director. | Pendiente |
| `GET` | `/api/v1/credentials/my-cards` y `/api/v1/student/id-card` | Listado de carnets multi-rol y datos del carnet digital CR80. | Pendiente |
| `GET` | `/api/v1/reports/attendance-pdf` | Emisión de Actas de Asistencia oficiales en PDF. | Pendiente |

### 5.4 Diagrama de Secuencia — Flujo Crítico 1: Autenticación Web y Móvil (`AuthService` + Sanctum)

```mermaid
sequenceDiagram
    actor Cliente as Navegador (Web) o UnefaApp (Movil)
    participant Req as LoginRequest
    participant Ctrl as LoginController
    participant Svc as AuthService
    participant DB as MySQL (user_account / failed_attempt / audit_log)

    Cliente->>Req: POST /login o POST /api/v1/auth/login
    Req->>Req: Normaliza login (cedula+nacionalidad o correo) y valida regex
    Req->>Ctrl: Datos validados
    Ctrl->>Svc: attemptLogin(login, password, ip, channel)
    Svc->>DB: Verifica RateLimiter y failed_attempt (max 5 en 15 min)
    alt Bloqueado por intentos excesivos
        Svc-->>Ctrl: ok=false, status 429 (API) o 423 (Web)
        Ctrl-->>Cliente: Error de bloqueo temporal
    else Permitido
        Svc->>DB: Busca UserAccount activo y verifica Hash::check(password_hash)
        alt Credenciales invalidas o cuenta inactiva
            Svc->>DB: Registra fallo en failed_attempt y audit_log
            Svc-->>Ctrl: ok=false, status 401
            Ctrl-->>Cliente: Error de credenciales invalidas
        else Credenciales validas
            Svc->>DB: Obtiene primaryActiveRoleName() por hierarchy_level y limpia fallos
            alt Peticion API (/api/v1/*)
                Ctrl->>Svc: issueMobileToken(user, device_name, ip)
                Svc->>DB: Revoca token previo del dispositivo, crea token Sanctum (12 h) y log API_LOGIN_SUCCESS
                Ctrl-->>Cliente: 200 JSON (token Bearer, role, user + profile)
            else Peticion Web
                Ctrl->>Ctrl: Auth::login(user), session()->regenerate()
                Ctrl->>Svc: recordWebLogin(user, ip) -> audit_log (LOGIN_SUCCESS)
                Ctrl-->>Cliente: 302 Redirect al dashboard del rol
            end
        end
    end
```

### 5.5 Diagrama de Secuencia — Flujo Crítico 2: Asignación de Coordinador por el Director (Patrón Controller → Service → DAO)

```mermaid
sequenceDiagram
    actor Director
    participant MW as Middleware (auth + active.user + role:Director)
    participant Req as AssignCoordinatorRequest
    participant Ctrl as DirectorController
    participant Svc as DirectorDashboardService
    participant DAO as CareerDAO / RoleDAO / AuditLogDAO
    participant DB as MySQL

    Director->>MW: POST /dashboard/director/coordinadores (career_id, coordinator_id)
    MW->>Req: Verifica cuenta Approved y rol Director o Super Administrator
    Req->>Req: Sanea entradas con Sanitizer y valida reglas
    Req->>Ctrl: Peticion autorizada
    Ctrl->>Svc: assignCoordinator(directorId, careerId, coordinatorId, ip)
    Svc->>DAO: Valida rol activo del coordinador y actualiza career.coordinator_id
    DAO->>DB: UPDATE career SET coordinator_id = ? WHERE id = ?
    Svc->>DAO: Registra evento en AuditLogDAO
    DAO->>DB: INSERT INTO audit_log
    Svc-->>Ctrl: Resultado (ok, message)
    Ctrl-->>Director: 302 Redirect a dashboard.director con flash director_status
```

---

## 6. Instalación, Configuración, Pruebas y Despliegue

### 6.1 Prerrequisitos del Entorno
- **Backend / Preview Web:** PHP `>= 8.3` (extensiones `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`), Composer `2.x`, MySQL `8.0+` o MariaDB `10.4+`.
- **Compilación Assets Web:** Node.js `18+` y `npm`.
- **App Móvil (`UnefaApp`):** Node.js `18+` y `pnpm` (compatible con `lockfileVersion 9.0`).

### 6.2 Variables de Entorno (`origin/Backend:.env.example`)

| Variable | Descripción | Valor Ejemplo / Recomendado |
| :--- | :--- | :--- |
| `APP_NAME` | Nombre de la aplicación | `"Portal UNEFA"` |
| `APP_ENV` | Entorno de ejecución (`local`, `production`) | `local` |
| `APP_KEY` | Clave de cifrado Laravel (generada con `key:generate`) | `base64:[generada]` |
| `APP_DEBUG` | Modo depuración (desactivar en producción) | `true` (local) / `false` (prod) |
| `APP_URL` | URL base del portal | `http://127.0.0.1:8000` |
| `BCRYPT_ROUNDS` | Coste de hashing Bcrypt para contraseñas | `12` |
| `DB_CONNECTION` | Driver de base de datos (`mysql` en dev/prod, `sqlite` en tests) | `mysql` |
| `DB_HOST` / `DB_PORT` | Host y puerto de MySQL/MariaDB | `127.0.0.1` / `3306` |
| `DB_DATABASE` | Nombre del esquema UNEFA | `unefa_asistencias` |
| `DB_USERNAME` / `DB_PASSWORD` | Credenciales de conexión MySQL | `[Por definir]` |
| `SESSION_DRIVER` | Almacenamiento de sesión (`database` o `cookie`) | `database` *(se configurará en `.env` de producción)* |
| `SESSION_LIFETIME` | Duración de sesión por inactividad en minutos | `15` *(parámetro definitivo; `.env.example` se configurará en producción)* |
| `SESSION_DOMAIN` | Dominio de cookie de sesión | `localhost` |
| `SANCTUM_STATEFUL_DOMAINS` | Dominios autorizados para API stateful Sanctum | `localhost,localhost:8000,127.0.0.1,127.0.0.1:8000` |
| `MAIL_MAILER` / `MAIL_HOST` / `MAIL_PORT` | Configuración SMTP para códigos OTP 2FA y recuperación | `[Por definir en producción]` (`log` en local) |
| `EXPO_PUBLIC_API_URL` | Variable cliente en `UnefaApp` para apuntar a `/api/v1` | `[Por definir]` (ej. `http://127.0.0.1:8000/api/v1`) |

### 6.3 Comandos de Instalación y Ejecución Local

#### 1. Backend Laravel 12 (`origin/Backend`)
```bash
# Instalación inicial completa (Composer, .env, APP_KEY, migraciones, npm, build)
composer run setup

# Configurar DB_CONNECTION=mysql en .env y poblar base de datos desde cero con catálogo inicial
php artisan migrate:fresh --seed

# Ejecutar entorno de desarrollo completo (servidor PHP, colas, Pail logs y Vite)
composer run dev
```

#### 2. Ejecución de Pruebas Automatizadas (`Backend`)
`phpunit.xml` ejecuta automáticamente contra **SQLite `:memory:`** con `BCRYPT_ROUNDS=4`, `CACHE_STORE=array` y `SESSION_DRIVER=array`. La suite incluye `tests/Feature/StudentDashboardTest.php` (aislamiento de datos por estudiante, control RBAC 403, sanitización XSS y validación de contraseñas/cédula):
```bash
composer run test
# o directamente:
php artisan test
```

#### 3. Vista Previa de `UnefaWeb` (Rama `Frontend` sin Laravel completo)
```powershell
cd UnefaWeb\tools\preview
composer install

cd ..\..
.\iniciar-vista-previa.bat
# Disponible en http://127.0.0.1:8099 (redirige a /landing)

# Opcional: recompilar Tailwind CSS 3.4.19
npm install
npm run build:css
```

#### 4. Ejecución y Verificación de `UnefaApp` (Rama `Frontend`)
```powershell
cd UnefaApp
pnpm install
pnpm web            # Navegador
# Alternativas: pnpm start | pnpm android | pnpm ios

# Calidad de código
pnpm lint
pnpm exec tsc --noEmit
```

#### 5. Despliegue a Producción (`Backend` Laravel 12)
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan optimize

# Opcional: comandos individuales de caché (si se requiere regenerar alguno por separado)
# php artisan config:cache
# php artisan route:cache
# php artisan view:cache
```

---

## 7. Seguridad, Mantenimiento y Brechas de Integración

### 7.1 Controles de Seguridad Implementados en Código (`origin/Backend`)
- **Modelo de Autenticación Personalizado (`config/auth.php`):** El proveedor `users` apunta a `App\Models\UserAccount` (no al `User` por defecto), sobrescribiendo `getAuthPassword()` hacia `password_hash` y ocultando en serialización JSON (`$hidden`) los campos `password_hash`, `security_token_hash`, `security_pin_hash` y `qr_token`.
- **Protección contra Fuerza Bruta (`AuthService`):** Doble capa mediante `Illuminate\Support\Facades\RateLimiter` y persistencia en `failed_attempt` (bloqueo al alcanzar `MAX_ATTEMPTS = 5` dentro de `WINDOW_MINUTES = 15`, devolviendo HTTP `429` en API y `423` en web).
- **Gestión de Tokens Móviles (`Laravel Sanctum 4.5.0`):** Revocación del token previo del mismo `device_name`, vigencia explícita de `12 horas` (`TOKEN_TTL_HOURS`) y eliminación inmediata del token al cerrar sesión (`LogoutController`) o si la cuenta deja de estar activa (`EnsureUserIsActive`).
- **Higiene de Sesión Web (`LogoutController`):** Al cerrar sesión ejecuta `Auth::guard('web')->logout()`, `flush()`, `invalidate()`, `regenerateToken()` y borrado explícito de la cookie de sesión y `XSRF-TOKEN`.
- **Sanitización y Reglas de Entrada (`Sanitizer`, `RegisterRequest`, `DirectorDashboardRequest`):**
  - Cédula: solo dígitos (`7` a `9` caracteres en registro).
  - Nombres y apellidos: solo letras Unicode y espacios (`/^[\pL\s]+$/u`).
  - Contraseña: `8` a `16` caracteres con al menos 1 minúscula, 1 mayúscula, 1 dígito y 1 símbolo del conjunto `#$/&+/`.
  - Limpieza XSS con `strip_tags` + `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
- **Auditoría (`AuditLogDAO`):** Registra en `audit_log` inicios/cierres web y API (`LOGIN_SUCCESS`, `API_LOGIN_SUCCESS`, `LOGOUT`, `API_LOGOUT`), consultas de dashboards y asignación de coordinadores con dirección IP.
- **Usuario Semilla de Arranque (`UnefaInitialDataSeeder`):** Super Administrador `admin` (`admin@unefa.edu.ve`, cédula `V-00000000`, `qr_token: UNEFA-QR-V00000000`, carnet `CARNET-ADMIN-0001`). **Acción obligatoria en producción:** rotar la contraseña inicial `admin123` inmediatamente tras el despliegue.

### 7.2 Brechas Técnicas Detectadas entre `Backend`, `Frontend` y `Documentacion` (Para Conciliación)

| # | Área | Hallazgo Verificado en Repositorio | Acción Recomendada |
| :---: | :--- | :--- | :--- |
| 1 | **Versión de Tailwind CSS** | `origin/Backend/package.json` declara **Tailwind CSS `^4.0.0`** (`@tailwindcss/vite`), mientras `Frontend/UnefaWeb` y `Frontend/UnefaApp` usan **Tailwind CSS `3.4.19`**. | Unificar criterio CSS al integrar las vistas de `Frontend/UnefaWeb` dentro de `Backend`. |
| 2 | **Dependencia faltante en `RegisterController`** | `origin/Backend:app/Http/Controllers/RegisterController.php` inyecta `App\Services\SecurityTokenService`, pero esa clase no existe actualmente en `app/Services/`. | Crear e inyectar `SecurityTokenService` o ajustar el constructor de `RegisterController` antes de desplegar `/registro`. |
| 3 | **Parámetros de Seguridad y `.env.example`** | Los parámetros finales de seguridad son **5 intentos fallidos** (`MAX_ATTEMPTS = 5` en `AuthService`) y **15 minutos** (`WINDOW_MINUTES = 15` / inactividad). El archivo `.env.example` mantiene valores base de desarrollo (y `SESSION_DRIVER` duplicado). | Configurar `.env` con los valores definitivos al desplegar en producción. |
| 4 | **Arquitectura de Vistas Web** | `origin/Backend` renderiza 4 vistas separadas (`dashboard/{student,teacher,coordinator,director}.blade.php`), mientras `Frontend/UnefaWeb` evolucionó a un dashboard modular unificado (`dashboard/index.blade.php` + `sections/{estudiante,profesor,coordinador}/*`). | Sincronizar las rutas y controladores de `Backend` con el nuevo esquema de secciones de `Frontend/UnefaWeb`. |
| 5 | **Módulos Pendientes en API/Console** | `routes/console.php` solo contiene el comando `inspire` (respaldo semanal automático pendiente) y `routes/api.php` aún no expone endpoints de 2FA, carnets, sesiones QR ni actas PDF. | Implementar los endpoints de la sección 5.3 y la tarea programada de backup `mysqldump` en `routes/console.php`. |
