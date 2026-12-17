{{-- Panel principal de Super Administrador (estado general del sistema y métricas globales) --}}
@include('partials.dashboard.coord-responsive-styles')

@php
    $actividadReciente = [
        ['usuario' => 'Gral. Rafael Mendoza', 'accion' => 'Consulta de indicadores', 'detalle' => 'Revisión de consolidado institucional por carrera', 'ip' => '190.72.14.80', 'fecha' => 'Hoy, 10:15 AM'],
        ['usuario' => 'Dr. Marcos Peña', 'accion' => 'Validación de expediente', 'detalle' => 'Aprobación de fotografía 3:4 (V-29.112.405)', 'ip' => '190.72.14.84', 'fecha' => 'Hoy, 09:42 AM'],
        ['usuario' => 'Administrador TI', 'accion' => 'Respaldo completado', 'detalle' => 'Copia verificada del sistema institucional', 'ip' => '127.0.0.1', 'fecha' => 'Hoy, 04:00 AM'],
    ];

    $intentosFallidos = [
        ['identificador' => 'V-28.901.112', 'tipo' => 'Inicio de sesión', 'ip' => '186.94.22.14', 'fecha' => 'Hoy, 10:08 AM'],
        ['identificador' => 'V-14.230.890', 'tipo' => 'Verificación PIN', 'ip' => '190.72.14.88', 'fecha' => 'Hoy, 09:19 AM'],
        ['identificador' => 'admin', 'tipo' => 'Inicio de sesión', 'ip' => '45.182.9.201', 'fecha' => 'Ayer, 11:47 PM'],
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
        'valor' => '2',
        'subtitulo' => '1 coordinación por asignar',
        'borde' => 'border-t-unefa-gold',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Intentos Fallidos (24 h)',
        'valor' => '4',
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

{{-- Fila superior simétrica: Estado del Sistema | Bitácora Reciente --}}
<div class="coord-two-col">
    <section aria-labelledby="saSystemStatusTitle" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <h2 id="saSystemStatusTitle" class="text-base font-extrabold text-unefa-navy">Estado General del Sistema</h2>
            <span class="px-2.5 py-1 rounded-full bg-[#d1fae5] text-[#065f46] text-xs font-extrabold">Operativo</span>
        </div>
        <div class="coord-panel-body p-5 flex flex-col justify-center">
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
    </section>

    <section aria-labelledby="saAuditPreviewTitle" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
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
    </section>
</div>

{{-- Fila inferior simétrica: Intentos Fallidos | Mi Carnet Digital --}}
<div class="coord-two-col">
    <section aria-labelledby="saFailedPreviewTitle" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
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
                                <span class="px-2 py-0.5 rounded bg-[#ffdad6] text-[#93000a] font-bold">{{ $att['tipo'] }}</span>
                            </td>
                            <td data-label="Dirección IP" class="py-3 px-4 font-mono text-text-secondary">{{ $att['ip'] }}</td>
                            <td data-label="Fecha" class="py-3 px-4 text-right text-text-muted whitespace-nowrap">{{ $att['fecha'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section aria-labelledby="saCarnetWidgetTitle" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <h2 id="saCarnetWidgetTitle" class="min-w-0 text-base font-extrabold text-unefa-navy">Mi Carnet Digital</h2>
            <a href="{{ route('dashboard', ['rol' => $rol, 'seccion' => 'carnet']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Ver Carnet / QR →</a>
        </div>
        <div class="coord-panel-body p-5 flex items-center justify-center">
            <div class="w-full max-w-[32rem]">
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
            </div>
        </div>
    </section>
</div>
