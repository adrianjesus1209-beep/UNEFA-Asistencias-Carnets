{{-- Panel principal de Dirección Institucional (metrics.global) --}}
@php
    $resumenCarreras = [
        ['codigo' => 'SYS-ING', 'carrera' => 'Ingeniería de Sistemas', 'coordinador' => null, 'estudiantes' => 412, 'docentes' => 18, 'asistencia_pct' => '91.4%'],
        ['codigo' => 'TEL-ING', 'carrera' => 'Ingeniería de Telecomunicaciones', 'coordinador' => 'Dr. Marcos Peña Colmenares', 'estudiantes' => 268, 'docentes' => 12, 'asistencia_pct' => '89.2%'],
        ['codigo' => 'MEC-ING', 'carrera' => 'Ingeniería Mecánica', 'coordinador' => 'Prof. Elena Carolina Rivas', 'estudiantes' => 195, 'docentes' => 10, 'asistencia_pct' => '88.7%'],
        ['codigo' => 'ELE-ING', 'carrera' => 'Ingeniería Electrónica', 'coordinador' => null, 'estudiantes' => 164, 'docentes' => 9, 'asistencia_pct' => '90.1%'],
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
        'valor' => '4',
        'subtitulo' => '2 coordinaciones por asignar',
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

{{-- Consolidado institucional en pestañas (7fr) + Mi Carnet Digital (5fr) --}}
<div class="coord-two-col coord-two-col-carnet">
    <section data-tabs aria-label="Consolidado institucional de dirección" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div role="tablist" aria-label="Vistas de control institucional" class="unefa-tablist unefa-tablist-3">
            <button
                type="button"
                id="dirCareersTab"
                role="tab"
                aria-selected="true"
                aria-controls="dirCareersPanel"
                tabindex="0"
                class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
            >
                Consolidado por Carrera
            </button>
            <button
                type="button"
                id="dirAttendanceTab"
                role="tab"
                aria-selected="false"
                aria-controls="dirAttendancePanel"
                tabindex="-1"
                class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
            >
                Asistencias del Período
            </button>
            <button
                type="button"
                id="dirStatusSummaryTab"
                role="tab"
                aria-selected="false"
                aria-controls="dirStatusSummaryPanel"
                tabindex="-1"
                class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
            >
                Cuentas y Matrícula
            </button>
        </div>

        {{-- Panel 1: Consolidado por Carrera --}}
        <div id="dirCareersPanel" role="tabpanel" aria-labelledby="dirCareersTab">
            <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
                <h2 id="dirCareersTitle" class="text-base font-extrabold text-unefa-navy">Consolidado por Carrera</h2>
                <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'coordinadores']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Gestionar coordinadores →</a>
            </div>
            <div class="coord-panel-body coord-table-wrap" tabindex="0" role="region" aria-labelledby="dirCareersTitle">
                <table class="coord-table text-left text-xs">
                    <caption class="sr-only">Indicadores globales por carrera</caption>
                    <thead>
                        <tr class="bg-bg-secondary border-b border-border-primary text-[0.7rem] font-extrabold uppercase tracking-wider text-text-muted">
                            <th scope="col" class="py-3 px-4">Código</th>
                            <th scope="col" class="py-3 px-4">Carrera</th>
                            <th scope="col" class="py-3 px-4">Coordinador</th>
                            <th scope="col" class="py-3 px-4">Est.</th>
                            <th scope="col" class="py-3 px-4">Doc.</th>
                            <th scope="col" class="py-3 px-4">Asist.</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach($resumenCarreras as $carrera)
                            <tr>
                                <th scope="row" class="py-3 px-4 font-mono font-bold text-unefa-blue">{{ $carrera['codigo'] }}</th>
                                <td data-label="Carrera" class="py-3 px-4 font-semibold text-unefa-navy">{{ $carrera['carrera'] }}</td>
                                <td data-label="Coordinador" class="py-3 px-4">
                                    @if($carrera['coordinador'])
                                        <span class="font-semibold text-text-secondary">{{ $carrera['coordinador'] }}</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-[#ffdad6] text-[#93000a] font-bold">Sin asignar</span>
                                    @endif
                                </td>
                                <td data-label="Estudiantes" class="py-3 px-4 font-mono font-bold">{{ $carrera['estudiantes'] }}</td>
                                <td data-label="Docentes" class="py-3 px-4 font-mono font-bold">{{ $carrera['docentes'] }}</td>
                                <td data-label="Asistencia" class="py-3 px-4 font-mono font-extrabold text-[#047857]">{{ $carrera['asistencia_pct'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.dashboard.table-pagination', ['perPage' => 3, 'ariaLabel' => 'Paginación de carreras'])
        </div>

        {{-- Panel 2: Resumen de Asistencias del Período --}}
        <div id="dirAttendancePanel" role="tabpanel" aria-labelledby="dirAttendanceTab" hidden class="hidden">
            <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
                <h2 id="dirAttendanceTitle" class="text-base font-extrabold text-unefa-navy">Resumen de Asistencias del Período</h2>
                <span class="px-2.5 py-1 rounded-full bg-[#d1fae5] text-[#065f46] text-xs font-extrabold">2,156 registros</span>
            </div>
            <div class="coord-panel-body coord-table-wrap" tabindex="0" role="region" aria-labelledby="dirAttendanceTitle">
                <table class="coord-table text-left text-xs">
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
                                    <span class="px-2.5 py-1 rounded-full font-extrabold {{ $fila['clase'] }}">{{ $fila['etiqueta'] }}</span>
                                </th>
                                <td data-label="Origen" class="py-3 px-4 text-text-secondary">{{ $fila['origen'] }}</td>
                                <td data-label="Registros" class="py-3 px-4 text-right font-mono font-bold text-unefa-navy">{{ number_format($fila['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.dashboard.table-pagination', ['perPage' => 3, 'ariaLabel' => 'Paginación de resumen de asistencias'])
        </div>

        {{-- Panel 3: Estado de Cuentas y Matrícula --}}
        <div id="dirStatusSummaryPanel" role="tabpanel" aria-labelledby="dirStatusSummaryTab" hidden class="hidden">
            <div class="px-5 py-4 border-b border-border-primary">
                <h2 id="dirStatusSummaryTitle" class="text-base font-extrabold text-unefa-navy">Estado de Cuentas y Matrícula</h2>
            </div>
            <div class="p-4 sm:p-6">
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
        </div>
    </section>

    <section aria-labelledby="dirCarnetWidgetTitle" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <h2 id="dirCarnetWidgetTitle" class="text-base font-extrabold text-unefa-navy">Mi Carnet Digital</h2>
            <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'carnet']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Ver Carnet / QR →</a>
        </div>
        <div class="p-4 sm:p-6">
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

            <div class="mt-3 flex items-center justify-between text-xs">
                <span class="font-semibold text-text-muted">QR Dinámico · Rotación en <strong class="font-mono text-unefa-navy" id="dashQrCountdown">46s</strong></span>
                <span class="text-[0.7rem] font-bold text-[#047857]">HMAC-SHA256</span>
            </div>
            <div class="w-full h-1.5 bg-bg-tertiary rounded-full overflow-hidden mt-1.5">
                <div id="dashQrBar" class="h-full bg-unefa-gold transition-all duration-1000" style="width: 76%;"></div>
            </div>
        </div>
    </section>
</div>
