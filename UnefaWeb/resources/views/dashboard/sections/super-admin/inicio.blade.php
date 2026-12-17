{{-- Panel principal de Super Administrador (estado general del sistema y métricas globales) --}}
@php
    $actividadReciente = [
        ['usuario' => 'Gral. Rafael Mendoza', 'accion' => 'Consulta de indicadores', 'ip' => '190.72.14.80', 'fecha' => 'Hoy, 10:15 AM'],
        ['usuario' => 'Dr. Marcos Peña', 'accion' => 'Validación de expediente', 'ip' => '190.72.14.84', 'fecha' => 'Hoy, 09:42 AM'],
        ['usuario' => 'Administrador TI', 'accion' => 'Respaldo completado', 'ip' => '127.0.0.1', 'fecha' => 'Hoy, 04:00 AM'],
        ['usuario' => 'Prof. Elena Rivas', 'accion' => 'Apertura de sesión de clase', 'ip' => '190.72.14.88', 'fecha' => 'Hoy, 08:45 AM'],
        ['usuario' => 'Dr. Marcos Peña', 'accion' => 'Validación de inscripción', 'ip' => '190.72.14.84', 'fecha' => 'Ayer, 03:20 PM'],
    ];

    $intentosFallidos = [
        ['identificador' => 'V-28.901.112', 'tipo' => 'Inicio de sesión', 'ip' => '186.94.22.14', 'fecha' => 'Hoy, 10:08 AM'],
        ['identificador' => 'V-14.230.890', 'tipo' => 'Verificación PIN', 'ip' => '190.72.14.88', 'fecha' => 'Hoy, 09:19 AM'],
        ['identificador' => 'admin', 'tipo' => 'Inicio de sesión', 'ip' => '45.182.9.201', 'fecha' => 'Ayer, 11:47 PM'],
        ['identificador' => 'V-30.120.441', 'tipo' => 'Inicio de sesión', 'ip' => '190.72.18.12', 'fecha' => 'Ayer, 06:15 PM'],
        ['identificador' => 'V-11.234.567', 'tipo' => 'Verificación PIN', 'ip' => '190.72.14.84', 'fecha' => 'Ayer, 02:11 PM'],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Panel de Soporte Técnico Central',
    'descripcion' => 'Estado general de la plataforma, indicadores institucionales, seguridad y respaldo de información.',
    'fecha' => 'Operación Normal · Período 2026-1',
])

{{-- Accesos directos simétricos a los 5 módulos operativos --}}
<nav aria-label="Módulos de administración del sistema" class="coord-nav-grid-5">
    <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'carreras']) }}" class="coord-nav-link rounded-lg bg-unefa-navy text-white text-xs font-extrabold no-underline hover:bg-unefa-navy-soft">
        Carreras y Coordinadores →
    </a>
    <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'seguridad-pin']) }}" class="coord-nav-link rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">
        PIN y Verificación 2FA
    </a>
    <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'auditoria']) }}" class="coord-nav-link rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">
        Auditoría y Bitácora
    </a>
    <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'respaldos']) }}" class="coord-nav-link rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">
        Respaldos del Sistema
    </a>
    <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'carnet']) }}" class="coord-nav-link rounded-lg bg-white border border-border-primary text-xs font-bold text-unefa-navy no-underline hover:bg-bg-secondary">
        Mi Carnet Digital
    </a>
</nav>

{{-- Métricas globales simétricas --}}
<section aria-label="Indicadores generales del sistema" class="coord-kpi-grid-4">
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Cuentas Activas',
        'valor' => '714',
        'subtitulo' => '18 solicitudes por aprobar',
        'borde' => 'border-t-unefa-blue',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Carreras Registradas',
        'valor' => '5',
        'subtitulo' => '2 coordinaciones por asignar',
        'borde' => 'border-t-unefa-gold',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Intentos Fallidos (24 h)',
        'valor' => '5',
        'subtitulo' => 'Monitoreo de seguridad activo',
        'borde' => 'border-t-unefa-red',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Último Respaldo',
        'valor' => 'Hoy 04:00',
        'subtitulo' => 'Integridad verificada (18.4 MB)',
        'borde' => 'border-t-unefa-green',
        'tamanoValor' => 'text-2xl',
        'valorClase' => 'text-unefa-green',
    ])
</section>

{{-- Monitoreo y estado del sistema en pestañas (7fr) + Mi Carnet Digital (5fr) --}}
<div class="coord-two-col coord-two-col-carnet">
    <section data-tabs aria-label="Monitoreo y estado general del sistema" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div role="tablist" aria-label="Vistas de monitoreo del sistema" class="unefa-tablist unefa-tablist-3">
            <button
                type="button"
                id="saAuditPreviewTab"
                role="tab"
                aria-selected="true"
                aria-controls="saAuditPreviewPanel"
                tabindex="0"
                class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
            >
                Actividad en Bitácora
            </button>
            <button
                type="button"
                id="saFailedPreviewTab"
                role="tab"
                aria-selected="false"
                aria-controls="saFailedPreviewPanel"
                tabindex="-1"
                class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
            >
                Intentos Fallidos
            </button>
            <button
                type="button"
                id="saSystemStatusTab"
                role="tab"
                aria-selected="false"
                aria-controls="saSystemStatusPanel"
                tabindex="-1"
                class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
            >
                Estado del Sistema
            </button>
        </div>

        {{-- Panel 1: Bitácora Reciente --}}
        <div id="saAuditPreviewPanel" role="tabpanel" aria-labelledby="saAuditPreviewTab">
            <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
                <h2 id="saAuditPreviewTitle" class="text-base font-extrabold text-unefa-navy">Actividad Reciente en Bitácora</h2>
                <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'auditoria']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Ver bitácora completa →</a>
            </div>
            <div class="coord-panel-body coord-table-wrap" tabindex="0" role="region" aria-labelledby="saAuditPreviewTitle">
                <table class="coord-table text-left text-xs">
                    <caption class="sr-only">Últimos eventos registrados en la bitácora del sistema</caption>
                    <thead>
                        <tr class="bg-bg-secondary border-b border-border-primary text-[0.7rem] font-extrabold uppercase tracking-wider text-text-muted">
                            <th scope="col" class="py-3 px-4">Usuario / Acción</th>
                            <th scope="col" class="py-3 px-4">Dirección IP</th>
                            <th scope="col" class="py-3 px-4 text-right">Fecha</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach($actividadReciente as $ev)
                            <tr>
                                <th scope="row" class="py-3 px-4">
                                    <span class="block font-bold text-unefa-navy">{{ $ev['usuario'] }}</span>
                                    <span class="block text-[0.72rem] text-text-secondary mt-0.5">{{ $ev['accion'] }}</span>
                                </th>
                                <td data-label="Dirección IP" class="py-3 px-4 font-mono text-text-secondary">{{ $ev['ip'] }}</td>
                                <td data-label="Fecha" class="py-3 px-4 text-right text-text-muted whitespace-nowrap">{{ $ev['fecha'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.dashboard.table-pagination', ['perPage' => 3, 'ariaLabel' => 'Paginación de actividad reciente'])
        </div>

        {{-- Panel 2: Intentos Fallidos --}}
        <div id="saFailedPreviewPanel" role="tabpanel" aria-labelledby="saFailedPreviewTab" hidden class="hidden">
            <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
                <h2 id="saFailedPreviewTitle" class="text-base font-extrabold text-unefa-navy">Intentos Fallidos Recientes</h2>
                <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'auditoria']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Ver detalle →</a>
            </div>
            <div class="coord-panel-body coord-table-wrap" tabindex="0" role="region" aria-labelledby="saFailedPreviewTitle">
                <table class="coord-table text-left text-xs">
                    <caption class="sr-only">Últimos intentos fallidos de acceso</caption>
                    <thead>
                        <tr class="bg-bg-secondary border-b border-border-primary text-[0.7rem] font-extrabold uppercase tracking-wider text-text-muted">
                            <th scope="col" class="py-3 px-4">Identificador</th>
                            <th scope="col" class="py-3 px-4">Tipo</th>
                            <th scope="col" class="py-3 px-4">Dirección IP</th>
                            <th scope="col" class="py-3 px-4 text-right">Fecha</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach($intentosFallidos as $att)
                            <tr>
                                <th scope="row" class="py-3 px-4 font-mono font-bold text-unefa-navy">{{ $att['identificador'] }}</th>
                                <td data-label="Tipo" class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded bg-[#ffdad6] text-[#93000a] font-bold whitespace-nowrap">{{ $att['tipo'] }}</span>
                                </td>
                                <td data-label="Dirección IP" class="py-3 px-4 font-mono text-text-secondary">{{ $att['ip'] }}</td>
                                <td data-label="Fecha" class="py-3 px-4 text-right text-text-muted whitespace-nowrap">{{ $att['fecha'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.dashboard.table-pagination', ['perPage' => 3, 'ariaLabel' => 'Paginación de intentos fallidos'])
        </div>

        {{-- Panel 3: Estado General del Sistema --}}
        <div id="saSystemStatusPanel" role="tabpanel" aria-labelledby="saSystemStatusTab" hidden class="hidden">
            <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
                <h2 id="saSystemStatusTitle" class="text-base font-extrabold text-unefa-navy">Estado General del Sistema</h2>
                <span class="px-2.5 py-1 rounded-full bg-[#d1fae5] text-[#065f46] text-xs font-extrabold">Operativo</span>
            </div>
            <div class="p-4 sm:p-6">
                <dl class="grid grid-cols-1 gap-2.5 text-xs">
                    <div class="coord-kv-row p-3 rounded-lg bg-bg-secondary border border-border-primary">
                        <dt class="font-bold text-text-secondary">Usuarios con acceso aprobado</dt>
                        <dd class="font-mono font-black text-unefa-navy">714</dd>
                    </div>
                    <div class="coord-kv-row p-3 rounded-lg bg-bg-secondary border border-border-primary">
                        <dt class="font-bold text-text-secondary">Autoridades con PIN de seguridad activo</dt>
                        <dd class="font-mono font-black text-[#047857]">3</dd>
                    </div>
                    <div class="coord-kv-row p-3 rounded-lg bg-bg-secondary border border-border-primary">
                        <dt class="font-bold text-text-secondary">Códigos de verificación vigentes</dt>
                        <dd class="font-mono font-black text-unefa-gold-dark">2</dd>
                    </div>
                    <div class="coord-kv-row p-3 rounded-lg bg-bg-secondary border border-border-primary">
                        <dt class="font-bold text-text-secondary">Respaldos almacenados este mes</dt>
                        <dd class="font-mono font-black text-unefa-blue">12</dd>
                    </div>
                </dl>
            </div>
        </div>
    </section>

    <section aria-labelledby="saCarnetWidgetTitle" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <h2 id="saCarnetWidgetTitle" class="text-base font-extrabold text-unefa-navy">Mi Carnet Digital</h2>
            <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'carnet']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Ver Carnet / QR →</a>
        </div>
        <div class="p-4 sm:p-6">
            @include('partials.dashboard.carnet-card', [
                'modo' => 'compacto',
                'titular' => $titular,
                'bordeCompacto' => 'border-unefa-navy',
                'tituloCompacto' => 'UNEFA · Soporte Técnico Central',
                'estadoCompacto' => 'VIGENTE',
                'subtituloCompacto' => $titular['cargo'] ?? 'Super Administrador TI',
                'qrId' => 'saDashMiniQr',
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
