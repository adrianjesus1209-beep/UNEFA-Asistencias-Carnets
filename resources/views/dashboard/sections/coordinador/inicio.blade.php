{{-- Panel principal de Coordinación Académica --}}
@php
    $sesiones = [
        ['seccion' => '01S-2610-D1', 'asignatura' => 'Ingeniería de Software', 'docente' => 'Elena Rivas', 'horario' => 'Lun/Jue · 08:45', 'estado' => 'En curso', 'estadoClase' => 'bg-unefa-green/10 text-[#047857]'],
        ['seccion' => '01S-2610-N1', 'asignatura' => 'Ingeniería de Software', 'docente' => 'Juan Blanco', 'horario' => 'Mar/Vie · 17:30', 'estado' => 'Programada', 'estadoClase' => 'bg-bg-tertiary text-unefa-blue'],
        ['seccion' => '02S-2612-D1', 'asignatura' => 'Arquitectura de Software', 'docente' => 'Ana Morales', 'horario' => 'Mié/Vie · 10:30', 'estado' => 'Cerrada', 'estadoClase' => 'bg-bg-tertiary text-text-muted'],
    ];

    $asistenciaDocente = [
        ['nombre' => 'Elena Carolina Rivas Mendoza', 'cedula' => 'V-14.230.890', 'seccion' => '01S-2610-D1', 'hora' => '08:42', 'estado' => 'En aula', 'estadoClase' => 'bg-unefa-green/10 text-[#047857]'],
        ['nombre' => 'Juan Carlos Blanco Pérez', 'cedula' => 'V-12.345.678', 'seccion' => '01S-2610-N1', 'hora' => '—', 'estado' => 'Pendiente', 'estadoClase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
        ['nombre' => 'Ana María Morales Díaz', 'cedula' => 'V-10.987.654', 'seccion' => '02S-2612-D1', 'hora' => '10:24', 'estado' => 'En aula', 'estadoClase' => 'bg-unefa-green/10 text-[#047857]'],
    ];

    $actas = [
        ['seccion' => '01S-2610-D1', 'asignatura' => 'Ingeniería de Software', 'docente' => 'Elena Rivas', 'fecha' => '27/11/2026', 'estado' => 'Consignada', 'estadoClase' => 'bg-unefa-green/10 text-[#047857]'],
        ['seccion' => '01S-2610-N1', 'asignatura' => 'Ingeniería de Software', 'docente' => 'Juan Blanco', 'fecha' => '26/11/2026', 'estado' => 'Pendiente', 'estadoClase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
        ['seccion' => '02S-2612-D1', 'asignatura' => 'Arquitectura de Software', 'docente' => 'Ana Morales', 'fecha' => '25/11/2026', 'estado' => 'Consignada', 'estadoClase' => 'bg-unefa-green/10 text-[#047857]'],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Panel de Coordinación Académica',
    'descripcion' => 'Gestión de docentes, periodos, sesiones y asistencia de la carrera.',
    'fecha' => 'Periodo Académico 2026-II',
])

<nav aria-label="Accesos rápidos de coordinación" class="flex flex-wrap gap-2">
    <a href="#coordPeriod" class="px-3 py-2 rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">Periodo académico</a>
    <a href="#coordTeachers" class="px-3 py-2 rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">Profesores</a>
    <a href="#coordSessions" class="px-3 py-2 rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">Sesiones de clase</a>
    <a href="#coordAttendance" class="px-3 py-2 rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">Asistencia docente</a>
    <a href="#coordActs" class="px-3 py-2 rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">Actas de asistencia</a>
</nav>

<section aria-label="Resumen académico" class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Docentes Adscritos',
        'valor' => '22',
        'valorId' => 'coordTeacherCount',
        'subtitulo' => 'Personal académico',
        'borde' => 'border-t-unefa-blue',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Secciones Activas',
        'valor' => '24',
        'subtitulo' => 'Periodo 2026-II',
        'borde' => 'border-t-unefa-gold',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Asistencia Docente',
        'valor' => '20 / 22',
        'subtitulo' => '91% de cumplimiento',
        'borde' => 'border-t-unefa-green',
        'tamanoValor' => 'text-2xl',
        'valorClase' => 'text-unefa-green',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Actas Consignadas',
        'valor' => '18 / 24',
        'subtitulo' => '6 pendientes de entrega',
        'borde' => 'border-t-unefa-red',
        'tamanoValor' => 'text-2xl',
        'valorClase' => 'text-unefa-gold-dark',
    ])
</section>

<section id="coordPeriod" aria-labelledby="coordPeriodTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden scroll-mt-20">
    <div class="px-5 py-4 border-b border-border-primary">
        <span class="text-[0.68rem] font-extrabold uppercase tracking-wider text-unefa-blue">Calendario Académico</span>
        <h2 id="coordPeriodTitle" class="text-base font-extrabold text-unefa-navy mt-0.5">Apertura y cierre de periodos</h2>
    </div>
    <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-4">
        <article class="rounded-xl border border-border-primary bg-bg-secondary p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-text-muted">Periodo actual</p>
                    <h3 class="text-xl font-black text-unefa-navy mt-1">2026-II</h3>
                </div>
                <span id="coordCurrentPeriodStatus" class="px-2.5 py-1 rounded-full bg-unefa-green/10 text-[#047857] text-xs font-extrabold">Abierto</span>
            </div>
            <button type="button" id="coordClosePeriod" aria-pressed="true" data-period="2026-II" class="mt-4 min-h-[2.75rem] px-4 py-2 rounded-lg bg-unefa-red text-white text-sm font-bold cursor-pointer hover:opacity-90">
                Cerrar periodo 2026-II
            </button>
        </article>
        <article class="rounded-xl border border-border-primary bg-bg-secondary p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-text-muted">Siguiente periodo</p>
                    <h3 class="text-xl font-black text-unefa-navy mt-1">2027-I</h3>
                </div>
                <span id="coordNextPeriodStatus" class="px-2.5 py-1 rounded-full bg-bg-tertiary text-text-muted text-xs font-extrabold">Pendiente</span>
            </div>
            <button type="button" id="coordOpenPeriod" aria-pressed="false" data-period="2027-I" class="mt-4 min-h-[2.75rem] px-4 py-2 rounded-lg bg-unefa-gold text-unefa-navy border border-unefa-gold-dark text-sm font-bold cursor-pointer hover:bg-unefa-gold-light">
                Abrir periodo 2027-I
            </button>
        </article>
    </div>
    <p id="coordPeriodFeedback" class="px-5 pb-4 text-xs text-text-muted" role="status">Los cambios del periodo son una demostración local y no se guardan en el servidor.</p>
</section>

<section id="coordTeachers" aria-labelledby="coordTeachersTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden scroll-mt-20">
    <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-[0.68rem] font-extrabold uppercase tracking-wider text-unefa-blue">Personal Académico</span>
            <h2 id="coordTeachersTitle" class="text-base font-extrabold text-unefa-navy mt-0.5">Profesores</h2>
        </div>
        <button type="button" id="coordAddTeacherButton" class="inline-flex items-center justify-center min-h-[2.75rem] px-4 py-2 rounded-lg bg-unefa-gold text-unefa-navy border border-unefa-gold-dark text-sm font-extrabold cursor-pointer hover:bg-unefa-gold-light">
            Crear profesor
        </button>
    </div>
    <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="coordTeachersTitle">
        <table class="w-full text-left border-collapse text-sm">
            <caption class="sr-only">Profesores adscritos a la carrera</caption>
            <thead>
                <tr class="bg-bg-secondary border-b border-border-primary text-[0.7rem] font-extrabold uppercase tracking-wider text-text-muted">
                    <th scope="col" class="py-3 px-4">Profesor</th>
                    <th scope="col" class="py-3 px-4">Cédula</th>
                    <th scope="col" class="py-3 px-4">Correo</th>
                    <th scope="col" class="py-3 px-4">Área</th>
                </tr>
            </thead>
            <tbody id="coordTeachersBody" class="divide-y divide-border-subtle">
                <tr>
                    <th scope="row" class="py-3 px-4 font-bold text-unefa-navy">Elena Carolina Rivas Mendoza</th>
                    <td class="py-3 px-4 font-mono text-xs">V-14.230.890</td>
                    <td class="py-3 px-4">elena.rivas@unefa.edu.ve</td>
                    <td class="py-3 px-4">Ingeniería de Sistemas</td>
                </tr>
                <tr>
                    <th scope="row" class="py-3 px-4 font-bold text-unefa-navy">Juan Carlos Blanco Pérez</th>
                    <td class="py-3 px-4 font-mono text-xs">V-12.345.678</td>
                    <td class="py-3 px-4">juan.blanco@unefa.edu.ve</td>
                    <td class="py-3 px-4">Redes y Teleproceso</td>
                </tr>
                <tr>
                    <th scope="row" class="py-3 px-4 font-bold text-unefa-navy">Ana María Morales Díaz</th>
                    <td class="py-3 px-4 font-mono text-xs">V-10.987.654</td>
                    <td class="py-3 px-4">ana.morales@unefa.edu.ve</td>
                    <td class="py-3 px-4">Arquitectura de Software</td>
                </tr>
            </tbody>
        </table>
    </div>
    <p id="coordTeacherFeedback" class="px-5 py-3 text-xs text-text-muted" role="status" aria-live="polite"></p>
</section>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
    <section id="coordSessions" aria-labelledby="coordSessionsTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden scroll-mt-20">
        <div class="px-5 py-4 border-b border-border-primary">
            <span class="text-[0.68rem] font-extrabold uppercase tracking-wider text-unefa-blue">Supervisión de Clases</span>
            <h2 id="coordSessionsTitle" class="text-base font-extrabold text-unefa-navy mt-0.5">Sesiones de clase</h2>
        </div>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="coordSessionsTitle">
            <table class="w-full text-left border-collapse text-sm">
                <caption class="sr-only">Sesiones de clase de la carrera</caption>
                <thead>
                    <tr class="bg-bg-secondary border-b border-border-primary text-[0.7rem] font-extrabold uppercase tracking-wider text-text-muted">
                        <th scope="col" class="py-3 px-4">Sección / Asignatura</th>
                        <th scope="col" class="py-3 px-4">Docente</th>
                        <th scope="col" class="py-3 px-4">Horario</th>
                        <th scope="col" class="py-3 px-4">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @foreach($sesiones as $sesion)
                        <tr>
                            <th scope="row" class="py-3 px-4">
                                <span class="block font-mono text-xs font-bold text-unefa-blue">{{ $sesion['seccion'] }}</span>
                                <span class="block mt-1 font-semibold text-unefa-navy">{{ $sesion['asignatura'] }}</span>
                            </th>
                            <td class="py-3 px-4 text-text-secondary">{{ $sesion['docente'] }}</td>
                            <td class="py-3 px-4 text-xs text-text-secondary whitespace-nowrap">{{ $sesion['horario'] }}</td>
                            <td class="py-3 px-4"><span class="px-2 py-1 rounded text-[0.68rem] font-extrabold {{ $sesion['estadoClase'] }}">{{ $sesion['estado'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section id="coordAttendance" aria-labelledby="coordAttendanceTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden scroll-mt-20">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="text-[0.68rem] font-extrabold uppercase tracking-wider text-unefa-blue">Control de Personal</span>
                <h2 id="coordAttendanceTitle" class="text-base font-extrabold text-unefa-navy mt-0.5">Asistencia de profesores</h2>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-unefa-green/10 text-[#047857] text-xs font-extrabold">20 de 22 presentes</span>
        </div>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="coordAttendanceTitle">
            <table class="w-full text-left border-collapse text-sm">
                <caption class="sr-only">Registro de asistencia de profesores a sus sesiones</caption>
                <thead>
                    <tr class="bg-bg-secondary border-b border-border-primary text-[0.7rem] font-extrabold uppercase tracking-wider text-text-muted">
                        <th scope="col" class="py-3 px-4">Profesor</th>
                        <th scope="col" class="py-3 px-4">Sección</th>
                        <th scope="col" class="py-3 px-4">Registro</th>
                        <th scope="col" class="py-3 px-4">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @foreach($asistenciaDocente as $registro)
                        <tr>
                            <th scope="row" class="py-3 px-4">
                                <span class="block font-bold text-unefa-navy">{{ $registro['nombre'] }}</span>
                                <span class="block mt-0.5 font-mono text-[0.68rem] text-text-muted">{{ $registro['cedula'] }}</span>
                            </th>
                            <td class="py-3 px-4 font-mono text-xs text-unefa-blue">{{ $registro['seccion'] }}</td>
                            <td class="py-3 px-4 text-xs text-text-secondary">{{ $registro['hora'] }}</td>
                            <td class="py-3 px-4"><span class="px-2 py-1 rounded text-[0.68rem] font-extrabold {{ $registro['estadoClase'] }}">{{ $registro['estado'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>

<section id="coordActs" aria-labelledby="coordActsTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden scroll-mt-20">
    <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
        <div>
            <span class="text-[0.68rem] font-extrabold uppercase tracking-wider text-unefa-blue">Registro Académico</span>
            <h2 id="coordActsTitle" class="text-base font-extrabold text-unefa-navy mt-0.5">Actas de asistencia</h2>
        </div>
        <span class="text-xs font-bold text-text-muted">18 de 24 consignadas · Periodo 2026-II</span>
    </div>
    <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="coordActsTitle">
        <table class="w-full text-left border-collapse text-sm">
            <caption class="sr-only">Actas de asistencia consignadas y pendientes de la carrera</caption>
            <thead>
                <tr class="bg-bg-secondary border-b border-border-primary text-[0.7rem] font-extrabold uppercase tracking-wider text-text-muted">
                    <th scope="col" class="py-3 px-4">Sección</th>
                    <th scope="col" class="py-3 px-4">Asignatura</th>
                    <th scope="col" class="py-3 px-4">Docente</th>
                    <th scope="col" class="py-3 px-4">Fecha</th>
                    <th scope="col" class="py-3 px-4">Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle">
                @foreach($actas as $acta)
                    <tr>
                        <th scope="row" class="py-3 px-4 font-mono text-xs font-bold text-unefa-blue">{{ $acta['seccion'] }}</th>
                        <td class="py-3 px-4 font-semibold text-unefa-navy">{{ $acta['asignatura'] }}</td>
                        <td class="py-3 px-4 text-text-secondary">{{ $acta['docente'] }}</td>
                        <td class="py-3 px-4 text-xs text-text-secondary whitespace-nowrap">{{ $acta['fecha'] }}</td>
                        <td class="py-3 px-4"><span class="px-2 py-1 rounded text-[0.68rem] font-extrabold {{ $acta['estadoClase'] }}">{{ $acta['estado'] }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<dialog id="coordAddTeacherDialog" closedby="any" aria-labelledby="coordAddTeacherTitle" class="m-auto w-[min(92vw,34rem)] rounded-xl border-2 border-unefa-navy bg-white p-6 text-text-primary shadow-2xl">
    <div class="flex items-start justify-between gap-4 border-b border-border-primary pb-3">
        <div>
            <span class="text-[0.68rem] font-extrabold uppercase tracking-wider text-unefa-blue">Personal Académico</span>
            <h2 id="coordAddTeacherTitle" class="text-lg font-black text-unefa-navy mt-0.5">Crear profesor</h2>
        </div>
        <button type="button" id="coordCloseTeacherDialog" aria-label="Cerrar formulario" class="text-xl font-bold text-text-muted cursor-pointer bg-transparent border-0">×</button>
    </div>
    <form id="coordAddTeacherForm" class="mt-4 flex flex-col gap-4">
        <label class="flex flex-col gap-1.5 text-xs font-bold text-unefa-navy">
            Nombre y apellido
            <input id="coordNewTeacherName" name="nombre" type="text" required autocomplete="name" class="h-11 px-3 rounded-lg bg-surface-input border border-border-primary text-sm font-medium">
        </label>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <label class="flex flex-col gap-1.5 text-xs font-bold text-unefa-navy">
                Cédula
                <input id="coordNewTeacherId" name="cedula" type="text" required placeholder="V-12.345.678" class="h-11 px-3 rounded-lg bg-surface-input border border-border-primary text-sm font-medium">
            </label>
            <label class="flex flex-col gap-1.5 text-xs font-bold text-unefa-navy">
                Correo institucional
                <input id="coordNewTeacherEmail" name="correo" type="email" required autocomplete="email" placeholder="nombre@unefa.edu.ve" class="h-11 px-3 rounded-lg bg-surface-input border border-border-primary text-sm font-medium">
            </label>
        </div>
        <label class="flex flex-col gap-1.5 text-xs font-bold text-unefa-navy">
            Área académica
            <input id="coordNewTeacherArea" name="area" type="text" required class="h-11 px-3 rounded-lg bg-surface-input border border-border-primary text-sm font-medium">
        </label>
        <p class="text-xs text-text-muted">Registro de demostración local; no se guarda en el servidor.</p>
        <div class="flex justify-end gap-3 pt-2">
            <button type="button" id="coordCancelTeacherDialog" class="min-h-[2.75rem] px-4 py-2 rounded-lg bg-white border border-border-primary text-unefa-navy text-sm font-bold cursor-pointer">Cancelar</button>
            <button type="submit" class="min-h-[2.75rem] px-5 py-2 rounded-lg bg-unefa-gold text-unefa-navy border border-unefa-gold-dark text-sm font-extrabold cursor-pointer">Crear profesor</button>
        </div>
    </form>
</dialog>
