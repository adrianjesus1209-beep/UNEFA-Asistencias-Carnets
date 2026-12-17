{{-- Panel principal de Coordinación Académica (metrics.global y supervisión de carrera) --}}
@include('partials.dashboard.coord-responsive-styles')

@php
    $sesiones = [
        ['seccion' => '01S-2610-D1', 'asignatura' => 'Ingeniería de Software', 'docente' => 'Elena Rivas', 'horario' => 'Lun 08:00 - 10:00', 'estado' => 'En curso', 'estadoClase' => 'bg-[#d1fae5] text-[#065f46]'],
        ['seccion' => '01S-2610-N1', 'asignatura' => 'Ingeniería de Software', 'docente' => 'Juan Blanco', 'horario' => 'Mar 17:30 - 19:30', 'estado' => 'Programada', 'estadoClase' => 'bg-bg-tertiary text-unefa-blue'],
        ['seccion' => '02S-2612-D1', 'asignatura' => 'Arquitectura de Software', 'docente' => 'Ana Morales', 'horario' => 'Mié 10:30 - 12:30', 'estado' => 'Cerrada', 'estadoClase' => 'bg-bg-tertiary text-text-muted'],
    ];

    $asistenciaDocente = [
        ['nombre' => 'Elena Carolina Rivas Mendoza', 'cedula' => 'V-14.230.890', 'seccion' => '01S-2610-D1', 'hora' => '08:42', 'estado' => 'En aula', 'estadoClase' => 'bg-[#d1fae5] text-[#065f46]'],
        ['nombre' => 'Juan Carlos Blanco Pérez', 'cedula' => 'V-12.345.678', 'seccion' => '01S-2610-N1', 'hora' => '—', 'estado' => 'Pendiente', 'estadoClase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
        ['nombre' => 'Ana María Morales Díaz', 'cedula' => 'V-10.987.654', 'seccion' => '02S-2612-D1', 'hora' => '10:24', 'estado' => 'En aula', 'estadoClase' => 'bg-[#d1fae5] text-[#065f46]'],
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

{{-- Accesos directos simétricos (1 col móvil · 2x2 tablet · 4x1 escritorio) --}}
<nav aria-label="Módulos de coordinación" class="coord-nav-grid">
    <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'gestion-academica']) }}" class="coord-nav-link rounded-lg bg-unefa-navy text-white text-xs font-extrabold no-underline hover:bg-unefa-navy-soft">
        Gestión Académica y Horarios →
    </a>
    <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'inscripciones']) }}" class="coord-nav-link rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">
        Validar Inscripciones y Arrastres
    </a>
    <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'carnetizacion']) }}" class="coord-nav-link rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">
        Carnetización y Expedientes
    </a>
    <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'carnet']) }}" class="coord-nav-link rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">
        Mi Carnet Digital
    </a>
</nav>

{{-- Métricas globales simétricas (metrics.global) --}}
<section aria-label="Resumen académico" class="coord-kpi-grid-4">
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Docentes Adscritos',
        'valor' => '22',
        'subtitulo' => 'Con cátedra asignada',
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

{{-- Fila superior simétrica: Sesiones de clase | Asistencia de profesores --}}
<div class="coord-two-col">
    <section id="coordSessions" aria-labelledby="coordSessionsTitle" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <h2 id="coordSessionsTitle" class="text-base font-extrabold text-unefa-navy">Sesiones de clase</h2>
            <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'gestion-academica']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Administrar secciones →</a>
        </div>
        <div class="coord-panel-body coord-table-wrap" tabindex="0" role="region" aria-labelledby="coordSessionsTitle">
            <table class="coord-table text-left text-sm">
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
                            <td data-label="Docente" class="py-3 px-4 text-text-secondary">{{ $sesion['docente'] }}</td>
                            <td data-label="Horario" class="py-3 px-4 text-xs text-text-secondary whitespace-nowrap">{{ $sesion['horario'] }}</td>
                            <td data-label="Estado" class="py-3 px-4"><span class="px-2 py-1 rounded text-[0.68rem] font-extrabold {{ $sesion['estadoClase'] }}">{{ $sesion['estado'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section id="coordAttendance" aria-labelledby="coordAttendanceTitle" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <h2 id="coordAttendanceTitle" class="text-base font-extrabold text-unefa-navy">Asistencia de profesores</h2>
            <span class="px-2.5 py-1 rounded-full bg-[#d1fae5] text-[#065f46] text-xs font-extrabold">20 de 22 presentes</span>
        </div>
        <div class="coord-panel-body coord-table-wrap" tabindex="0" role="region" aria-labelledby="coordAttendanceTitle">
            <table class="coord-table text-left text-sm">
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
                            <td data-label="Sección" class="py-3 px-4 font-mono text-xs text-unefa-blue">{{ $registro['seccion'] }}</td>
                            <td data-label="Registro" class="py-3 px-4 text-xs text-text-secondary">{{ $registro['hora'] }}</td>
                            <td data-label="Estado" class="py-3 px-4"><span class="px-2 py-1 rounded text-[0.68rem] font-extrabold {{ $registro['estadoClase'] }}">{{ $registro['estado'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>

{{-- Fila inferior simétrica: Docentes adscritos | Mi Carnet Digital --}}
<div class="coord-two-col">
    <section id="coordTeachers" aria-labelledby="coordTeachersTitle" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <h2 id="coordTeachersTitle" class="text-base font-extrabold text-unefa-navy">Docentes con cátedra asignada</h2>
            <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'gestion-academica']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Asignar en Gestión Académica →</a>
        </div>
        <div class="coord-panel-body coord-table-wrap" tabindex="0" role="region" aria-labelledby="coordTeachersTitle">
            <table class="coord-table text-left text-sm">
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
                            <td data-label="Cédula" class="py-3 px-4 font-mono text-xs">{{ $doc['cedula'] }}</td>
                            <td data-label="Correo" class="py-3 px-4 text-xs text-text-secondary">{{ $doc['correo'] }}</td>
                            <td data-label="Asignatura" class="py-3 px-4 text-xs text-text-secondary">{{ $doc['asignaturas'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section aria-labelledby="coordCarnetWidgetTitle" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <h2 id="coordCarnetWidgetTitle" class="text-base font-extrabold text-unefa-navy">Mi Carnet Digital</h2>
            <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'carnet']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Ver Carnet / QR →</a>
        </div>
        <div class="coord-panel-body p-5 flex items-center justify-center">
            <div class="w-full max-w-[32rem]">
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
        </div>
    </section>
</div>
