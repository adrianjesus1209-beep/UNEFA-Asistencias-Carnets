# Manual Formal de Casos de Uso (Por Rol y Módulo)
## Sistema Unificado de Control de Asistencias y Carnetización Digital — UNEFA

> [!NOTE]
> Este documento esta basado en los requerimientos, migraciones y vistas que actualmente posee el sistema. El mismo se actualizará con el avance del desarrollo del sistema.

## 1. Casos de Uso — Público / Acceso General

### Explorar Portal Institucional y Oferta Académica
- **Actor:** Visitante / Aspirante / Comunidad Universitaria.
- **Vistas asociadas:** Landing.
- **Precondiciones:** Acceso a internet y navegador o app móvil.
- **Flujo Principal:**
  1. El usuario accede a la dirección principal del portal y es dirigido a la Landing Institucional.
  2. Navega por las secciones *La UNEFA*, *Carreras*, *Carnetización* y *Servicios*.
  3. Selecciona una facultad (Ingenierías, Licenciaturas o TSU) y elige una carrera para consultar su duración, competencias y materias.
  4. Opcionalmente marca los recaudos físicos en el verificador interactivo para conocer su porcentaje de preparación.

---

### Registro de Cuenta
- **Actor:** Nuevo Estudiante / Aspirante.
- **Módulo:** Registro.
- **Precondiciones:** La cédula y el correo electrónico no deben estar registrados previamente en el sistema.
- **Flujo Principal:**
  1. El usuario pulsa **Portal** desde la landing, luego pulsa **Registrar**.
  2. En el modulo de **Registro** ingresar los datos requeridos por el formulario.
- **Flujos Alternos / Excepciones:**
  - *A1 (Campos incompletos o inválidos):* El sistema impide avanzar al siguiente paso y resalta el error (formato de correo, contraseñas distintas o menos de 8 caracteres).
  - *A2 (Cédula o correo duplicado):* El sistema rechaza el registro e indica que ya existe una cuenta asociada.

---

### Inicio de Sesión por Canal (Estudiantes / Personal)
- **Actor:** Estudiante, Docente, Coordinador, Director, Super Administrador.
- **Módulo:** Autenticación y Seguridad (Login).
- **Precondiciones:** Poseer cuenta activa en el sistema.
- **Flujo Principal:**
  1. El usuario accede a la pantalla de Login y selecciona su canal correspondiente: **Estudiantes** o **Personal**.
  2. Selecciona V- o E-, escribe su número de cédula y su contraseña institucional.
  3. Pulsa **Acceder**.
  4. El sistema valida las credenciales, verifica que la cuenta esté activa y determina los roles asignados al usuario.
  5. Redirige al panel principal correspondiente al rol activo e inicia el conteo de sesión (cierre automático tras 10 minutos de inactividad).
- **Flujos Alternos / Excepciones:**
  - *A1 (Rol Director):* El sistema redirige obligatoriamente al paso de verificación 2FA.
  - *A2 (Credenciales incorrectas):* Registra el intento fallido. Al alcanzar **10 intentos fallidos en 15 minutos**, bloquea temporalmente el acceso.
  - *A3 (Canal equivocado):* Muestra aviso indicando usar la pestaña correcta (*Estudiantes* o *Personal*).
- **Postcondiciones:** Sesión autenticada activa y evento registrado en auditoría.

---

## 2. Casos de Uso — Rol Estudiante

### `CU-EST-01` — Consultar Panel Principal y Sesiones Activas
- **Actor:** Estudiante.
- **Módulo:** Control de Asistencias / Gestión Académica.
- **Precondiciones:** Sesión iniciada como Estudiante.
- **Flujo Principal:**
  1. Al ingresar, el sistema muestra el resumen de identidad académica, porcentaje de asistencia global, total de materias inscritas y estado del carnet.
  2. Si existe una clase abierta en ese momento, se resalta el banner **Sesión Abierta en Curso** con el reloj regresivo de tolerancia y el botón directo al escáner QR.
  3. El estudiante consulta la tabla **Clases de Hoy** y las notificaciones recientes.
- **Postcondiciones:** El estudiante visualiza su jornada académica diaria y accede con un clic a las acciones urgentes.

---

### `CU-EST-02` — Visualizar y Descargar Carnet Digital
- **Actor:** Estudiante.
- **Módulo:** Carnetización Digital.
- **Precondiciones:** Sesión activa y fotografía institucional aprobada para descarga PDF.
- **Flujo Principal:**
  1. El estudiante accede a al modulo de carnetizacion.
  2. Visualiza el anverso con su fotografía 3:4, datos personales, carrera, serial de credencial y código QR permanente.
  3. Pulsa **Descargar Carnet PDF** para obtener el archivo imprimible en formato CR80.
- **Flujos Alternos / Excepciones:**
  - *A1 (Fotografía pendiente o rechazada):* La descarga PDF permanece bloqueada y el sistema invita a completar la carga de fotografia.
- **Postcondiciones:** Credencial visualizada en pantalla o PDF descargado correctamente.

---

### `CU-EST-03` — Cargar y Recortar Fotografía Institucional
- **Actor:** Estudiante.
- **Módulo:** Carnetización Digital.
- **Precondiciones:** Contar con una imagen JPEG o PNG de hasta 5 MB (mínimo 600×800 px) o cámara disponible.
- **Flujo Principal:**
  1. El estudiante pulsa **Actualizar Fotografía (3:4)** desde su carnet o pestaña *Carnet* o **Mi Carnet** desde la App.
  2. Selecciona una fotografía desde su equipo, galería o cámara.
  3. Ajusta el encuadre mediante el control de **Zoom (100%–200%)** y el botón **Rotar 90°** hasta alinear su rostro dentro de la rejilla `3:4`.
  4. Revisa la vista previa integrada sobre la plantilla del carnet y verifica la lista de requisitos.
  5. Pulsa **Enviar Fotografía a Revisión**.
- **Flujos Alternos / Excepciones:**
  - *A1 (Formato o peso no permitido):* El sistema muestra alerta roja rechazando archivos fuera de JPEG/PNG o mayores a 5 MB.
- **Postcondiciones:** La fotografía queda en estado `PENDING` esperando validación del Coordinador, pausando temporalmente la emisión del PDF.

---

### `CU-EST-04` — Registrar Asistencia en Clase mediante Código QR
- **Actor:** Estudiante.
- **Módulo:** Control de Asistencias por QR.
- **Precondiciones:** Estar matriculado en la sección y que el docente mantenga la sesión de clase en estado `OPEN`.
- **Flujo Principal:**
  1. **Vía A (Presentando carnet al docente):** El estudiante abre su Carnet Digital o muestra su carnet físico para que el docente escanee su código QR permanente.
  2. **Vía B (Escaneando QR proyectado por Docente):** El estudiante entra a **Registrar Asistencia**, activa su cámara y enfoca el código QR proyectado por el docente.
  3. El sistema valida matrícula, estado abierto de la sesión y margen de tolerancia.
  4. Muestra la tarjeta de confirmación **ASISTENCIA REGISTRADA · PRESENTE** (o **TARDANZA** si excedió los minutos de tolerancia).
- **Flujos Alternos / Excepciones:**
  - *A1 (Registro duplicado):* Si el estudiante ya registró asistencia en esa sesión, el sistema impide el doble registro y notifica que ya está presente.
  - *A2 (Sesión cerrada):* El sistema rechaza el escaneo extemporáneo e indica que la clase ya culminó.
  - *A3 (Sin cámara o sin batería):* Solicita al docente el asentamiento manual.
- **Postcondiciones:** Presencia registrada con fecha, hora exacta y método `QR`.

---

### `CU-EST-05` — Consultar Horario Semanal y Descargar Planilla de Inscripción
- **Actor:** Estudiante.
- **Módulo:** Gestión Académica y Horarios.
- **Precondiciones:** Contar con asignaturas inscritas en el período activo.
- **Flujo Principal:**
  1. El estudiante ingresa a **Horario y Materias**.
  2. Visualiza la matriz semanal (Lunes a Sabado) con cada bloque de clase, código, aula y sección.
  3. Hace clic en cualquier bloque horario para abrir el detalle del docente y ubicación.
  4. Revisa la tabla resumen de carga académica (Unidades de Crédito y estado) y, si requiere comprobante, pulsa **Descargar Planilla de Inscripción**.
- **Postcondiciones:** Horario consultado y planilla PDF descargada.

---

### `CU-EST-06` — Consultar Historial de Asistencias y Consignar Justificativo
- **Actor:** Estudiante.
- **Módulo:** Control de Asistencias.
- **Precondiciones:** Sesión iniciada como Estudiante.
- **Flujo Principal:**
  1. El estudiante accede a **Historial de Asistencia** (o pestaña *Asistencias* en la app) y selecciona el período académico.
  2. Revisa los 4 indicadores globales: porcentaje de asistencia, sesiones presentes, tardanzas e inasistencias.
  3. Selecciona una asignatura específica y filtra sus sesiones por estado (`Todas`, `Presente`, `Tardanza`, `Justificada`, `Ausente`).
  4. Si requiere justificar una inasistencia médica o laboral, pulsa **Consignar Justificativo Médico / Laboral** y envía el respaldo para revisión académica.
- **Postcondiciones:** Historial auditado por el estudiante y solicitud de justificación registrada para validación.

---

### `CU-EST-07` — Inscribir Asignaturas con Validación de Prelaciones y Materias Arrastradas
- **Actor:** Estudiante.
- **Módulo:** Gestión Académica, Horarios y Prelaciones.
- **Precondiciones:** Período de inscripciones abierto y expediente aprobado.
- **Flujo Principal:**
  1. El estudiante selecciona las asignaturas y secciones que desea inscribir para el período activo.
  2. El sistema consulta el historial académico para validar reglas obligatorias:
     - Todas las **prelaciones** de cada asignatura deben estar aprobadas.
     - Las materias a inscribir no pueden solapar a otras en el horario academico. 
  3. Si cumple ambas reglas, registra la inscripción en estado *Pendiente* para validación de Coordinación.
- **Flujos Alternos / Excepciones:** 
  - *A1 (Prelación incumplida):* Rechaza la selección de la materia e indica cuál asignatura prerrequisito falta aprobar.
  - *A1 (Restriccion de Horario cruzado):* Rechaza la selección de la materia e indica que la materia "choca" con otra ya inscrita
- **Postcondiciones:** Solicitud de matrícula registrada respetando el pensum vigente.

---

### `CU-EST-08` — Actualizar Contraseña
- **Actor:** Estudiante.
- **Módulo:** Seguridad.
- **Precondiciones:** Sesión activa.
- **Flujo Principal:**
  1. El estudiante ingresa a **Seguridad de Cuenta** (Web) o **Perfil** (App).
  2. Para cambio de contraseña: introduce la contraseña actual, la nueva clave (mínimo 8 caracteres) y su confirmación, y guarda los cambios.
- **Flujos Alternos / Excepciones:**
  - *A1 (Contraseña actual incorrecta u olvidada):* El sistema impide actualizar la contraseña si la contraseña actual es incorrecta.
- **Postcondiciones:** Preguntas de recuperación y/o contraseña actualizadas de forma segura.

---

## 3. Casos de Uso — Rol Docente (Profesor)

### `CU-DOC-01` — Consultar Panel Docente y Carga Horaria Semanal
- **Actor:** Docente (Profesor).
- **Módulo:** Gestión Académica y Horarios.
- **Precondiciones:** Sesión iniciada por el canal **Personal** con rol Docente.
- **Flujo Principal:**
  1. El docente visualiza en su panel principal el número de secciones asignadas, total de estudiantes inscritos, asistencia promedio y si posee alguna sesión abierta.
  2. Accede a **Carga Horaria y Secciones** para inspeccionar su matriz semanal (diurna y nocturna) y las aulas asignadas.
  3. Al pulsar cualquier bloque horario, abre el detalle de la sección con acceso directo a la apertura de clase o al acta PDF.
- **Postcondiciones:** Carga docente verificada y lista para operar sesiones.

---

### `CU-DOC-02` — Abrir Sesión de Clase y Proyectar QR de Aula
- **Actor:** Docente (Profesor).
- **Módulo:** Control de Asistencias por QR.
- **Precondiciones:** Tener asignada al menos una sección en el período académico activo.
- **Flujo Principal:**
  1. El docente pulsa **Abrir Nueva Sesión**.
  2. Selecciona la sección, confirma la semana lectiva (1 a 16), el tipo de clase (*Regular* o *Extraordinaria*) y el margen de tolerancia en minutos (por defecto 15 min).
  3. Confirma la apertura: la sesión pasa a estado **ABIERTA**.
  4. En la vista donde se observa la sesión activa, el docente pulsa **Proyectar QR (Pantalla Completa)** para que los estudiantes escaneen el código desde sus dispositivos y observa la nómina actualizarse en vivo.
- **Postcondiciones:** Sesión de clase habilitada para recibir registros de asistencia.

---

### `CU-DOC-03` — Escanear Carnets Estudiantiles mediante QR
- **Actor:** Docente (Profesor).
- **Módulo:** Control de Asistencias por QR.
- **Precondiciones:** Tener al menos una sesión abierta (`OPEN`) y cámara web, lector USB o cámara móvil disponible.
- **Flujo Principal:**
  1. El docente ingresa a **Escanear Carnets** y verifica la sesión destino seleccionada.
  2. Activa la cámara.
  3. Escanea el código QR permanente del carnet digital o físico presentado por cada estudiante.
  4. El sistema valida la matrícula en la sección y registra al alumno como **PRESENTE** (dentro de la tolerancia) o **TARDANZA** (fuera de la tolerancia), añadiéndolo a la lista de escaneos validados.
- **Flujos Alternos / Excepciones:**
  - *A1 (Estudiante no inscrito en la sección):* Muestra alerta indicando que el carnet no pertenece a la nómina de esa sección.
  - *A2 (Carnet ya escaneado):* Informa que la asistencia de ese estudiante ya fue asentada en la sesión actual.
- **Postcondiciones:** Asistencia estudiantil registrada mediante método `QR`.

---

### `CU-DOC-04` — Registrar Asistencia Manual / Justificada y Cerrar Sesión de Clase
- **Actor:** Docente (Profesor).
- **Módulo:** Control de Asistencias por QR.
- **Precondiciones:** Sesión de clase abierta (o cerrada si se realiza una corrección auditada).
- **Flujo Principal:**
  1. En la nómina de **Sesión Activa**, el docente ubica al estudiante que requiere ajuste por contingencia técnica o justificativo presentado.
  2. Selecciona el estado correspondiente (*Presente*, *Tardanza* o *Justificado*) y escribe obligatoriamente una observación explicativa (método `Manual`).
  3. Al concluir el bloque horario, pulsa **Cerrar Sesión**.
  4. El sistema cambia la sesión a **CERRADA (`CLOSED`)**, marca automáticamente como **AUSENTE (`ABSENT`)** a todos los matriculados sin registro y bloquea nuevos escaneos QR.
- **Flujos Alternos / Excepciones:**
  - *A1 (Modificación posterior al cierre):* Si el docente realiza un cambio manual después de cerrada la sesión, el sistema lo permite únicamente dejando trazabilidad obligatoria en la bitácora de auditoría.
- **Postcondiciones:** Sesión cerrada, estadísticas consolidadas y datos listos para emisión de actas.

---

### `CU-DOC-05` — Consultar y Emitir Actas Oficiales de Asistencia en PDF
- **Actor:** Docente (Profesor).
- **Módulo:** Reportes, Actas PDF y Auditoría.
- **Precondiciones:** Tener secciones asignadas en el período lectivo.
- **Flujo Principal:**
  1. El docente accede a **Actas de Asistencia (PDF)** (o pestaña *Actas* en la app).
  2. Selecciona la sección a consultar.
  3. Revisa los KPIs del grupo: promedio de asistencia, sesiones cerradas, inscritos y estudiantes en riesgo, junto con el detalle por estudiante.
  4. Pulsa **Descargar Acta de Asistencia (PDF)** para generar el documento oficial con bloques de firma del docente y coordinador.
- **Postcondiciones:** Acta oficial PDF descargada y lista para consignación en Control de Estudios.

---

### `CU-DOC-06` — Gestionar Carnet Docente
- **Actor:** Docente (Profesor).
- **Módulo:** Seguridad / Carnetización Digital.
- **Precondiciones:** Sesión docente activa.
- **Flujo Principal:**
  1. En **Mi Carnet Docente**, consulta anverso/reverso de su credencial, actualiza su foto 3:4 (sujeta a revisión de Coordinación) o descarga el PDF 300 DPI.

---

## 4. Casos de Uso — Rol Coordinador

### `CU-COO-01` — Gestionar Períodos Académicos y Cronograma de Evaluación
- **Actor:** Coordinador de Carrera.
- **Módulo:** Gestión Académica y Horarios.
- **Precondiciones:** Sesión iniciada por canal **Personal** con rol Coordinador.
- **Flujo Principal:**
  1. El coordinador crea o abre un nuevo período académico indicando denominación (ej. `2026-1`), fecha de inicio, fecha de cierre y duración estándar de **16 semanas lectivas**.
  2. Registra en el cronograma los eventos oficiales del ciclo.
  3. Al culminar el semestre, ejecuta el cierre del período para consolidar el histórico.
- **Postcondiciones:** Período lectivo y calendario oficial activos para toda la carrera.

---

### `CU-COO-02` — Carga Docente
- **Actor:** Coordinador de Carrera.
- **Módulo:** Gestión Académica y Horarios.
- **Precondiciones:** Carrera adscrita al coordinador y docentes registrados en el sistema.
- **Flujo Principal:**
  1. El coordinador debe de tener mínimo una carrera a cargo para poder visualizar la malla curricular.
  3. Habilita y asigna docentes titulares a cada cátedra para el período en curso.
- **Postcondiciones:** Malla curricular, prelaciones y asignación docente disponibles para apertura de secciones.

---

### `CU-COO-03` — Planificar Secciones, Aulas y Horarios sin Solapamientos
- **Actor:** Coordinador de Carrera.
- **Módulo:** Gestión Académica y Horarios.
- **Precondiciones:** Período activo, asignatura definida y docente habilitado.
- **Flujo Principal:**
  1. El coordinador selecciona una sección (ej. `01S-2610-D1`) selecciona asignatura, docente titular, día de la semana, bloque horario (hora inicio – hora fin), aula.
  2. El sistema valida automáticamente la regla de **no solapamiento**: verifica que ni el aula física ni el docente tengan otra clase programada en ese mismo día y franja horaria.
  3. Confirmada la disponibilidad, publica la sección para inscripción estudiantil.
- **Flujos Alternos / Excepciones:**
  - *A1 (Conflicto de aula o docente):* El sistema bloquea el registro e indica la sección con la cual existe choque horario.
- **Postcondiciones:** Sección operativa publicada en los horarios de docentes y estudiantes.

---

### `CU-COO-04` — Validar Expedientes Estudiantiles y Matrículas
- **Actor:** Coordinador de Carrera.
- **Módulo:** Seguridad / M4 — Gestión Académica.
- **Precondiciones:** Estudiantes con recaudos cargados o solicitudes de inscripción en estado *Pendiente*.
- **Flujo Principal:**
  1. El coordinador consulta la bandeja de expedientes y documentos consignados por los estudiantes.
  2. Revisa cada recaudo y lo marca como **Aprobado** o **Rechazado** (indicando observaciones claras en caso de rechazo para subsanación).
  3. Valida las matrículas de sección verificando cupos y cumplimiento de prelaciones/arrastre.
- **Postcondiciones:** Cuenta y matrícula del estudiante formalmente habilitadas.

---

### `CU-COO-05` — Aprobar Fotografías 3:4 y Emitir Carnets Digitales por Rol
- **Actor:** Coordinador de Carrera.
- **Módulo:** Carnetización Digital.
- **Precondiciones:** Solicitudes de fotografía 3:4 en estado `PENDING` o usuarios aprobados sin credencial emitida.
- **Flujo Principal:**
  1. El coordinador revisa la fotografía 3:4 enviada por el estudiante o docente verificando los lineamientos institucionales (fondo claro, encuadre frontal, nitidez).
  2. Aprueba la fotografía y emite la credencial correspondiente al rol asignado, generando un **serial único de carnet**, fecha de emisión y fecha de vencimiento independientes por rol.
  3. El sistema notifica al titular y habilita la descarga del carnet PDF.
- **Flujos Alternos / Excepciones:**
  - *A1 (Fotografía rechazada):* El coordinador ingresa el motivo del rechazo y el titular recibe aviso para cargar una nueva imagen.
- **Postcondiciones:** Carnet digital oficial emitido y activo para el rol correspondiente.

---

## 5. Casos de Uso — Rol Director

### `CU-DIR-01` — Inicio de Sesión Reforzado con Verificación en Dos Pasos (2FA)
- **Actor:** Director de Extensión.
- **Módulo:** Autenticación y Seguridad.
- **Precondiciones:** Cuenta activa con rol Director y correo institucional configurado.
- **Flujo Principal:**
  1. El Director ingresa sus credenciales por la pestaña **Personal**.
  2. Al validar usuario y contraseña, el sistema genera un **código OTP aleatorio de 6 dígitos** con vigencia de **10 minutos** y lo envía al correo institucional del Director.
  3. El Director introduce el código de 6 dígitos en la pantalla de verificación 2FA.
  4. El sistema valida que el código esté vigente y no haya sido usado, lo invalida tras su consumo y abre la sesión ejecutiva.
- **Flujos Alternos / Excepciones:**
  - *A1 (Código expirado o incorrecto):* Se rechaza el ingreso, se registra en intentos fallidos y se ofrece generar un nuevo código.
- **Postcondiciones:** Sesión del Director iniciada bajo doble factor y registrada en auditoría.

---

### `CU-DIR-02` — Supervisión Ejecutiva Global y Reportes Institucionales
- **Actor:** Director de Núcleo.
- **Módulo:** Reportes, Actas PDF y Auditoría.
- **Precondiciones:** Sesión del Director autenticada con 2FA.
- **Flujo Principal:**
  1. El Director consulta el panel consolidado del núcleo con matrícula total, personal activo y porcentajes globales de asistencia estudiantil y docente por facultad y sede.
  2. Genera y descarga reportes ejecutivos consolidados en formato PDF para el Vicerrectorado Académico.
- **Postcondiciones:** Indicadores institucionales revisados y reportes ejecutivos descargados.

---

### `CU-DIR-03` — Autorizar Operaciones Críticas con Clave Secundaria Única (PIN)
- **Actor:** Director de Núcleo.
- **Módulo:** Autenticación y Seguridad.
- **Precondiciones:** Sesión del Director activa y Clave Secundaria Única configurada y vigente.
- **Flujo Principal:**
  1. El Director solicita ejecutar una operación administrativa de alto impacto (por ejemplo, designar/remover un coordinador).
  2. El sistema despliega un reto de confirmación solicitando la **Clave Secundaria Única (PIN)**.
  3. El Director ingresa su PIN; el sistema verifica su validez y fecha de vigencia.
  4. Al confirmarse, ejecuta la operación y deja trazabilidad completa en auditoría.
- **Flujos Alternos / Excepciones:**
  - *A1 (PIN incorrecto o vencido):* Deniega la operación y registra el intento fallido. Si el Director olvidó el PIN, debe solicitar su restablecimiento al Super Administrador.
- **Postcondiciones:** Actividad institucional crítica autorizada y auditada.

---

### `CU-DIR-04` — Asignar y Gestionar Coordinadores de Carrera
- **Actor:** Director de Núcleo.
- **Módulo:** Gestión Académica / Seguridad.
- **Precondiciones:** Sesión del Director activa y confirmación mediante Clave Secundaria Única.
- **Flujo Principal:**
  1. El Director selecciona la carrera o programa académico a gestionar.
  2. Asigna a un miembro del personal como **Coordinador de Carrera**.
  3. Confirma la acción ingresando su Clave Secundaria Única.
- **Postcondiciones:** Nuevo coordinador vinculado a la carrera con sus permisos operativos habilitados.

---

## 6. Casos de Uso — Rol Super Administrador

### `CU-ADM-01` — Auditar Bitácora del Sistema e Intentos Fallidos de Acceso
- **Actor:** Super Administrador.
- **Módulo:** Reportes y Auditoría.
- **Precondiciones:** Sesión autenticada con rol Super Administrador.
- **Flujo Principal:**
  1. El Super Administrador accede al módulo de auditoría.
  2. Filtra eventos por usuario, acción (login, escaneos QR, modificaciones post-cierre, emisión de carnets), rango de fechas o dirección IP.
  3. Inspecciona el registro de intentos fallidos (`login`, `2fa`, `pin`) para detectar patrones de fuerza bruta o incidencias de seguridad.
- **Postcondiciones:** Trazabilidad forense verificada para soporte técnico y seguridad.

---

### `CU-ADM-02` — Gestionar Respaldos de la Base de Datos
- **Actor:** Super Administrador.
- **Módulo:** Reportes y Auditoría.
- **Precondiciones:** Sesión autenticada con rol Super Administrador.
- **Flujo Principal:**
  1. El Super Administrador verifica el historial de respaldos automáticos semanales generados por el sistema (`backup_unefa_YYYYMMDD_HHMMSS.sql`).
  2. Ejecuta un respaldo manual bajo demanda antes de tareas de mantenimiento mayor o cierre de período.
  3. Verifica la integridad del archivo almacenado y registra la operación en auditoría.
- **Postcondiciones:** Copia de seguridad verificada y disponible para recuperación ante desastres.

---

### `CU-ADM-03` — Restablecer Clave Secundaria Única (PIN) del Director
- **Actor:** Super Administrador.
- **Módulo:** Autenticación y Seguridad.
- **Precondiciones:** Solicitud formal del Director y sesión activa de Super Administrador.
- **Flujo Principal:**
  1. El Super Administrador ubica la cuenta del Director y selecciona la acción exclusiva **Restablecer Clave Secundaria (PIN)**.
  2. El sistema invalida el PIN anterior, despacha un código de restablecimiento temporal al correo institucional del Director y exige la definición de una nueva clave secundaria en el próximo acceso.
  3. Registra la intervención en la bitácora de auditoría con usuario, IP y fecha exacta.
- **Postcondiciones:** Clave secundaria del Director restablecida de forma controlada y auditada.

---

## 7. Glosario de Referencia Rápida

- **Acta de Asistencia (PDF):** Consolidado oficial de asistencias por sección con porcentajes, alertas de riesgo (`<75%`) y firmas institucionales.
- **Carnet Digital (CR80):** Credencial electrónica oficial con foto 3:4 y código QR, exportable en PDF.
- **Clave Secundaria Única (PIN):** Clave adicional exclusiva del Director para confirmar decisiones administrativas críticas.
- **Código QR Permanente:** Identificador único asignado de por vida a cada cuenta universitaria para acreditación y control de asistencia.
- **Materia Arrastrada:** Asignatura reprobada que bloquea el avance a materias del semestre siguiente hasta ser aprobada.
- **Prelación:** Asignatura requisito que debe aprobarse antes de cursar otra materia dependiente.
- **Sesión de Clase (`OPEN` / `CLOSED`):** Registro formal de una clase impartida que controla la ventana válida de pase de lista y marca ausencias al cerrarse.
- **Tolerancia:** Margen en minutos desde la apertura de la sesión (por defecto 15 min) para considerar la llegada como *Presente* antes de marcar *Tardanza*.
- **Verificación en Dos Pasos (2FA):** Código OTP temporal de 6 dígitos enviado al correo del Director con 10 minutos de vigencia para completar su inicio de sesión.
