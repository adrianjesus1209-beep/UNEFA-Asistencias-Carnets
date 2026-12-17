{{-- Panel principal de Dirección Institucional (metrics.global) --}}
@include('partials.dashboard.coord-responsive-styles')

@php
    $resumenCarreras = [
        [
            'codigo' => 'SYS-ING',
            'carrera' => 'Ingeniería de Sistemas',
            'coordinador' => null,
            'estudiantes' => 412,
            'docentes' => 18,
            'asistencia_pct' => '91.4%',
        ],
        [
            'codigo' => 'TEL-ING',
            'carrera' => 'Ingeniería de Telecomunicaciones',
            'coordinador' => 'Dr. Marcos Peña Colmenares',
            'estudiantes' => 268,
            'docentes' => 12,
            'asistencia_pct' => '89.2%',
        ],
    ];

    $resumenAsistencia = [
        ['etiqueta' => 'Presentes', 'total' => 1842, 'origen' => 'Escaneo QR / Registro manual', 'clase' => 'bg-[#d1fae5] text-[#065f46]'],
        ['etiqueta' => 'Tardanzas', 'total' => 134, 'origen' => 'Dentro de tolerancia', 'clase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
        ['etiqueta' => 'Justificados', 'total' => 62, 'origen' => 'Justificación registrada', 'clase' => 'bg-bg-tertiary text-unefa-blue'],
        ['etiqueta' => 'Inasistencias', 'total' => 118, 'origen' => 'Al cierre de sesión', 'clase' => 'bg-[#ffdad6] text-[#93000a]'],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Panel de Dirección Institucional',
    'descripcion' => 'Indicadores institucionales por carrera, personal académico, matrícula y cumplimiento de asistencia.',
    'fecha' => 'Período Activo 2026-1',
])

{{-- Accesos rápidos simétricos --}}
<nav aria-label="Accesos rápidos de dirección" class="coord-nav-grid-2">
    <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'coordinadores']) }}" class="coord-nav-link rounded-lg bg-unefa-navy text-white text-xs font-extrabold no-underline hover:bg-unefa-navy-soft">
        Asignar Coordinadores de Carrera →
    </a>
    <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'carnet']) }}" class="coord-nav-link rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">
        Mi Carnet Digital
    </a>
</nav>

{{-- Indicadores globales simétricos --}}
<section aria-label="Indicadores globales institucionales" class="coord-kpi-grid-4">
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Estudiantes Activos',
        'valor' => '680',
        'subtitulo' => 'Matrícula regular vigente',
        'borde' => 'border-t-unefa-blue',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Docentes Activos',
        'valor' => '30',
        'subtitulo' => 'Personal académico activo',
        'borde' => 'border-t-unefa-gold',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Carreras Registradas',
        'valor' => '2',
        'subtitulo' => '1 coordinación por asignar',
        'borde' => 'border-t-unefa-red',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Asistencia del Período',
        'valor' => '90.6%',
        'subtitulo' => '2,038 asistencias válidas',
        'borde' => 'border-t-unefa-green',
        'tamanoValor' => 'text-2xl',
        'valorClase' => 'text-unefa-green',
    ])
</section>

{{-- Fila superior simétrica: Consolidado por Carrera | Resumen de Asistencias --}}
<div class="coord-two-col">
    <section aria-labelledby="dirCareersTitle" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <h2 id="dirCareersTitle" class="text-base font-extrabold text-unefa-navy">Consolidado por Carrera</h2>
            <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'coordinadores']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Gestionar coordinadores →</a>
        </div>
        <div class="coord-panel-body coord-table-wrap" tabindex="0" role="region" aria-labelledby="dirCareersTitle">
            <table class="coord-table text-left text-sm">
                <caption class="sr-only">Indicadores globales por carrera</caption>
                <thead>
                    <tr class="bg-bg-secondary border-b border-border-primary text-[0.7rem] font-extrabold uppercase tracking-wider text-text-muted">
                        <th scope="col" class="py-3 px-4">Código</th>
                        <th scope="col" class="py-3 px-4">Carrera</th>
                        <th scope="col" class="py-3 px-4">Coordinador</th>
                        <th scope="col" class="py-3 px-4">Estudiantes</th>
                        <th scope="col" class="py-3 px-4">Docentes</th>
                        <th scope="col" class="py-3 px-4">Asistencia</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @foreach($resumenCarreras as $carrera)
                        <tr>
                            <th scope="row" class="py-3 px-4 font-mono text-xs font-bold text-unefa-blue">{{ $carrera['codigo'] }}</th>
                            <td data-label="Carrera" class="py-3 px-4 font-semibold text-unefa-navy">{{ $carrera['carrera'] }}</td>
                            <td data-label="Coordinador" class="py-3 px-4 text-xs">
                                @if($carrera['coordinador'])
                                    <span class="font-semibold text-text-secondary">{{ $carrera['coordinador'] }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-[#ffdad6] text-[#93000a] font-bold">Sin asignar</span>
                                @endif
                            </td>
                            <td data-label="Estudiantes" class="py-3 px-4 font-mono text-xs font-bold">{{ $carrera['estudiantes'] }}</td>
                            <td data-label="Docentes" class="py-3 px-4 font-mono text-xs font-bold">{{ $carrera['docentes'] }}</td>
                            <td data-label="Asistencia" class="py-3 px-4 font-mono text-xs font-extrabold text-[#047857]">{{ $carrera['asistencia_pct'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section aria-labelledby="dirAttendanceTitle" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <h2 id="dirAttendanceTitle" class="text-base font-extrabold text-unefa-navy">Resumen de Asistencias del Período</h2>
            <span class="px-2.5 py-1 rounded-full bg-[#d1fae5] text-[#065f46] text-xs font-extrabold">2,156 registros</span>
        </div>
        <div class="coord-panel-body coord-table-wrap" tabindex="0" role="region" aria-labelledby="dirAttendanceTitle">
            <table class="coord-table text-left text-sm">
                <caption class="sr-only">Totales por estado de asistencia</caption>
                <thead>
                    <tr class="bg-bg-secondary border-b border-border-primary text-[0.7rem] font-extrabold uppercase tracking-wider text-text-muted">
                        <th scope="col" class="py-3 px-4">Estado</th>
                        <th scope="col" class="py-3 px-4">Origen</th>
                        <th scope="col" class="py-3 px-4 text-right">Registros</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @foreach($resumenAsistencia as $fila)
                        <tr>
                            <th scope="row" class="py-3 px-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-extrabold {{ $fila['clase'] }}">{{ $fila['etiqueta'] }}</span>
                            </th>
                            <td data-label="Origen" class="py-3 px-4 text-xs text-text-secondary">{{ $fila['origen'] }}</td>
                            <td data-label="Registros" class="py-3 px-4 text-right font-mono font-bold text-unefa-navy">{{ number_format($fila['total']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>

{{-- Fila inferior simétrica: Estado de Cuentas y Matrícula | Mi Carnet Digital --}}
<div class="coord-two-col">
    <section aria-labelledby="dirStatusSummaryTitle" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-border-primary">
            <h2 id="dirStatusSummaryTitle" class="text-base font-extrabold text-unefa-navy">Estado de Cuentas y Matrícula</h2>
        </div>
        <div class="coord-panel-body p-5 flex flex-col justify-center">
            <dl class="grid grid-cols-1 gap-2.5 text-xs">
                <div class="coord-kv-row p-3 rounded-lg bg-bg-secondary border border-border-primary">
                    <dt class="font-bold text-text-secondary">Cuentas institucionales aprobadas</dt>
                    <dd class="font-mono font-black text-unefa-navy">714</dd>
                </div>
                <div class="coord-kv-row p-3 rounded-lg bg-bg-secondary border border-border-primary">
                    <dt class="font-bold text-text-secondary">Solicitudes de ingreso pendientes</dt>
                    <dd class="font-mono font-black text-unefa-gold-dark">18</dd>
                </div>
                <div class="coord-kv-row p-3 rounded-lg bg-bg-secondary border border-border-primary">
                    <dt class="font-bold text-text-secondary">Inscripciones validadas por coordinación</dt>
                    <dd class="font-mono font-black text-[#047857]">1,940</dd>
                </div>
                <div class="coord-kv-row p-3 rounded-lg bg-bg-secondary border border-border-primary">
                    <dt class="font-bold text-text-secondary">Estudiantes con materias de arrastre</dt>
                    <dd class="font-mono font-black text-[#93000a]">27</dd>
                </div>
            </dl>
        </div>
    </section>

    <section aria-labelledby="dirCarnetWidgetTitle" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <h2 id="dirCarnetWidgetTitle" class="min-w-0 text-base font-extrabold text-unefa-navy">Mi Carnet Digital</h2>
            <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'carnet']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Ver Carnet / QR →</a>
        </div>
        <div class="coord-panel-body p-5 flex items-center justify-center">
            <div class="w-full max-w-[32rem]">
                @include('partials.dashboard.carnet-card', [
                    'modo' => 'compacto',
                    'titular' => $titular,
                    'bordeCompacto' => 'border-unefa-navy',
                    'tituloCompacto' => 'UNEFA · Dirección Institucional',
                    'estadoCompacto' => 'VIGENTE',
                    'subtituloCompacto' => $titular['cargo'] ?? 'Director Institucional',
                    'qrId' => 'dirDashMiniQr',
                    'qrTamanoCompacto' => 66,
                ])
            </div>
        </div>
    </section>
</div>
