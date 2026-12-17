{{-- Panel principal de Coordinación Académica (metrics.global y supervisión de carrera) --}}
@php
    $sesiones = [
        ['seccion' => '01S-2610-D1', 'asignatura' => 'Ingeniería de Software', 'docente' => 'Elena Rivas', 'horario' => 'Lun 08:00 - 10:00', 'estado' => 'En curso', 'estadoClase' => 'bg-unefa-green/10 text-[#047857]'],
        ['seccion' => '01S-2610-N1', 'asignatura' => 'Ingeniería de Software', 'docente' => 'Juan Blanco', 'horario' => 'Mar 17:30 - 19:30', 'estado' => 'Programada', 'estadoClase' => 'bg-bg-tertiary text-unefa-blue'],
        ['seccion' => '02S-2612-D1', 'asignatura' => 'Arquitectura de Software', 'docente' => 'Ana Morales', 'horario' => 'Mié 10:30 - 12:30', 'estado' => 'Cerrada', 'estadoClase' => 'bg-bg-tertiary text-text-muted'],
    ];

    $asistenciaDocente = [
        ['nombre' => 'Elena Carolina Rivas Mendoza', 'cedula' => 'V-14.230.890', 'seccion' => '01S-2610-D1', 'hora' => '08:42', 'estado' => 'En aula', 'estadoClase' => 'bg-unefa-green/10 text-[#047857]'],
        ['nombre' => 'Juan Carlos Blanco Pérez', 'cedula' => 'V-12.345.678', 'seccion' => '01S-2610-N1', 'hora' => '—', 'estado' => 'Pendiente', 'estadoClase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
        ['nombre' => 'Ana María Morales Díaz', 'cedula' => 'V-10.987.654', 'seccion' => '02S-2612-D1', 'hora' => '10:24', 'estado' => 'En aula', 'estadoClase' => 'bg-unefa-green/10 text-[#047857]'],
    ];

    $docentesAdscritos = [
        ['nombre' => 'Elena Carolina Rivas Mendoza', 'cedula' => 'V-14.230.890', 'correo' => 'elena.rivas@unefa.edu.ve', 'asignaturas' => 'Ingeniería de Software II'],
        ['nombre' => 'Juan Carlos Blanco Pérez', 'cedula' => 'V-12.345.678', 'correo' => 'juan.blanco@unefa.edu.ve', 'asignaturas' => 'Bases de Datos II'],
        ['nombre' => 'Ana María Morales Díaz', 'cedula' => 'V-10.987.654', 'correo' => 'ana.morales@unefa.edu.ve', 'asignaturas' => 'Arquitectura de Software'],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Panel de Coordinación Académica',
    'descripcion' => 'Métricas globales de la carrera, supervisión de sesiones de clase y accesos directos de gestión.',
    'fecha' => 'Periodo Académico 2026-II',
])

{{-- Accesos directos a las secciones reales del Coordinador --}}
<nav aria-label="Módulos de coordinación" class="flex flex-wrap gap-2">
    <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'gestion-academica']) }}" class="px-3.5 py-2 rounded-lg bg-unefa-navy text-white text-xs font-extrabold no-underline hover:bg-unefa-navy-soft">
        Gestión Académica y Horarios →
    </a>
    <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'inscripciones']) }}" class="px-3.5 py-2 rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">
        Validar Inscripciones y Arrastres
    </a>
    <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'carnetizacion']) }}" class="px-3.5 py-2 rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">
        Carnetización y Expedientes
    </a>
    <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'carnet']) }}" class="px-3.5 py-2 rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">
        Mi Carnet Digital
    </a>
</nav>

{{-- Métricas globales (metrics.global) --}}
<section aria-label="Resumen académico" class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Docentes Adscritos',
        'valor' => '22',
        'subtitulo' => 'Asignados en teacher_subject',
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
        'titulo' => 'Expedientes por Validar',
        'valor' => '14',
        'subtitulo' => 'Recaudos y fotos 3:4',
        'borde' => 'border-t-unefa-red',
        'tamanoValor' => 'text-2xl',
        'valorClase' => 'text-unefa-gold-dark',
    ])
</section>

<div class="grid grid-cols-1 xl:grid-cols-[7fr_5fr] gap-6 items-start">
    <div class="flex min-w-0 flex-col gap-6">
        <section id="coordSessions" aria-labelledby="coordSessionsTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
            <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="text-[0.68rem] font-extrabold uppercase tracking-wider text-unefa-blue">Supervisión de Clases</span>
                    <h2 id="coordSessionsTitle" class="text-base font-extrabold text-unefa-navy mt-0.5">Sesiones de clase</h2>
                </div>
                <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'gestion-academica']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Administrar secciones →</a>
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

        <section id="coordTeachers" aria-labelledby="coordTeachersTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
            <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="text-[0.68rem] font-extrabold uppercase tracking-wider text-unefa-blue">Personal Académico</span>
                    <h2 id="coordTeachersTitle" class="text-base font-extrabold text-unefa-navy mt-0.5">Docentes con cátedra asignada</h2>
                </div>
                <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'gestion-academica']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Asignar en Gestión Académica →</a>
            </div>
            <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="coordTeachersTitle">
                <table class="w-full text-left border-collapse text-sm">
                    <caption class="sr-only">Docentes asignados a asignaturas de la carrera</caption>
                    <thead>
                        <tr class="bg-bg-secondary border-b border-border-primary text-[0.7rem] font-extrabold uppercase tracking-wider text-text-muted">
                            <th scope="col" class="py-3 px-4">Docente</th>
                            <th scope="col" class="py-3 px-4">Cédula</th>
                            <th scope="col" class="py-3 px-4">Correo</th>
                            <th scope="col" class="py-3 px-4">Asignatura</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach($docentesAdscritos as $doc)
                            <tr>
                                <th scope="row" class="py-3 px-4 font-bold text-unefa-navy">{{ $doc['nombre'] }}</th>
                                <td class="py-3 px-4 font-mono text-xs">{{ $doc['cedula'] }}</td>
                                <td class="py-3 px-4 text-xs text-text-secondary">{{ $doc['correo'] }}</td>
                                <td class="py-3 px-4 text-xs text-text-secondary">{{ $doc['asignaturas'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="flex min-w-0 flex-col gap-6">
        <section aria-labelledby="coordCarnetWidgetTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
            <div class="px-5 py-3.5 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
                <h2 id="coordCarnetWidgetTitle" class="min-w-0 text-sm font-extrabold text-unefa-navy">Mi Carnet Digital</h2>
                <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'carnet']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Ver Carnet / QR →</a>
            </div>
            <div class="p-4">
                @include('partials.dashboard.carnet-card', [
                    'modo' => 'compacto',
                    'titular' => $titular,
                    'bordeCompacto' => 'border-unefa-navy',
                    'tituloCompacto' => 'UNEFA · Coordinación Académica',
                    'estadoCompacto' => 'VIGENTE',
                    'subtituloCompacto' => $titular['cargo'] ?? 'Coordinación de Carrera',
                    'qrId' => 'coordDashMiniQr',
                    'qrTamanoCompacto' => 66,
                ])
            </div>
        </section>

        <section id="coordAttendance" aria-labelledby="coordAttendanceTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
            <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="text-[0.68rem] font-extrabold uppercase tracking-wider text-unefa-blue">Control de Cátedra</span>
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
</div>
