{{-- Consulta de solo lectura de bitácora del sistema (audit_log) e intentos fallidos (failed_attempt) --}}
@php
    $bitacora = [
        ['usuario' => 'Gral. Rafael Mendoza', 'accion' => 'Consulta de indicadores', 'detalle' => 'Visualización del resumen institucional por carrera', 'ip' => '190.72.14.80', 'fecha' => '2026-12-16 10:15:22'],
        ['usuario' => 'Dr. Marcos Peña', 'accion' => 'Validación documental', 'detalle' => 'Aprobación de fotografía 3:4 de estudiante V-29.112.405', 'ip' => '190.72.14.84', 'fecha' => '2026-12-16 09:42:08'],
        ['usuario' => 'Prof. Elena Rivas', 'accion' => 'Apertura de sesión de clase', 'detalle' => 'Inicio de clase en sección 01S-2610-D1', 'ip' => '190.72.14.88', 'fecha' => '2026-12-16 08:45:03'],
        ['usuario' => 'Administrador TI', 'accion' => 'Respaldo de base de datos', 'detalle' => 'Generación automática de copia de respaldo diaria', 'ip' => '127.0.0.1', 'fecha' => '2026-12-16 04:00:01'],
        ['usuario' => 'Dr. Marcos Peña', 'accion' => 'Validación de inscripción', 'detalle' => 'Confirmación de matrícula en Arquitectura de Software', 'ip' => '190.72.14.84', 'fecha' => '2026-12-15 15:20:44'],
        ['usuario' => 'Prof. Juan Blanco', 'accion' => 'Cierre de sesión de clase', 'detalle' => 'Cierre de sesión sección 01S-2610-N1', 'ip' => '190.72.14.90', 'fecha' => '2026-12-15 19:32:10'],
    ];

    $intentosFallidos = [
        ['ip' => '186.94.22.14', 'tipo' => 'Inicio de sesión', 'identificador' => 'V-28.901.112', 'fecha' => '2026-12-16 10:08:41'],
        ['ip' => '190.72.14.88', 'tipo' => 'Validación de PIN', 'identificador' => 'V-14.230.890', 'fecha' => '2026-12-16 09:19:15'],
        ['ip' => '45.182.9.201', 'tipo' => 'Inicio de sesión', 'identificador' => 'admin', 'fecha' => '2026-12-15 23:47:50'],
        ['ip' => '190.72.18.12', 'tipo' => 'Inicio de sesión', 'identificador' => 'V-30.120.441', 'fecha' => '2026-12-15 18:15:09'],
        ['ip' => '190.72.14.84', 'tipo' => 'Validación de PIN', 'identificador' => 'V-11.234.567', 'fecha' => '2026-12-15 14:11:32'],
        ['ip' => '201.248.44.71', 'tipo' => 'Inicio de sesión', 'identificador' => 'V-25.881.094', 'fecha' => '2026-12-15 11:03:27'],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Auditoría y Bitácora del Sistema',
    'descripcion' => 'Registro histórico de acciones relevantes e intentos fallidos de autenticación (consulta de solo lectura).',
    'fecha' => 'Solo Lectura',
])

{{-- Bitácora e intentos fallidos en pestañas --}}
<section data-tabs aria-label="Registros de auditoría del sistema" class="bg-white rounded-xl border-[1.5px] border-border-primary shadow-panel overflow-hidden">
    <div role="tablist" aria-label="Secciones de auditoría" class="unefa-tablist unefa-tablist-2">
        <button
            type="button"
            id="saAuditLogTab"
            role="tab"
            aria-selected="true"
            aria-controls="saAuditLogPanel"
            tabindex="0"
            class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
        >
            Bitácora del Sistema
        </button>
        <button
            type="button"
            id="saFailedAttemptsTab"
            role="tab"
            aria-selected="false"
            aria-controls="saFailedAttemptsPanel"
            tabindex="-1"
            class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
        >
            Intentos Fallidos
        </button>
    </div>

    {{-- Panel 1: Bitácora de eventos (audit_log) --}}
    <div id="saAuditLogPanel" role="tabpanel" aria-labelledby="saAuditLogTab">
        <div class="coord-header-bar px-5 py-4 border-b border-border-primary">
            <div class="min-w-0">
                <h2 id="saAuditLogTitle" class="text-base font-extrabold text-unefa-navy">Bitácora de Eventos del Sistema</h2>
                <p class="text-xs text-text-muted mt-0.5">Trazabilidad inmutable de operaciones ejecutadas por los usuarios.</p>
            </div>
            <div class="coord-header-actions">
                <span class="px-2.5 py-1 rounded-full bg-bg-tertiary text-unefa-blue text-xs font-extrabold whitespace-nowrap">Solo lectura</span>
            </div>
        </div>

        <div class="coord-table-wrap" tabindex="0" role="region" aria-labelledby="saAuditLogTitle">
            <table class="coord-table text-left text-xs">
                <caption class="sr-only">Registro de auditoría del sistema</caption>
                <thead class="bg-bg-secondary text-text-muted uppercase font-bold">
                    <tr>
                        <th scope="col" class="px-4 py-3">Usuario</th>
                        <th scope="col" class="px-4 py-3">Acción</th>
                        <th scope="col" class="px-4 py-3">Detalle</th>
                        <th scope="col" class="px-4 py-3">Dirección IP</th>
                        <th scope="col" class="px-4 py-3 text-right">Fecha y Hora</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-primary">
                    @foreach($bitacora as $item)
                        <tr>
                            <th scope="row" class="px-4 py-3 font-bold text-unefa-navy">{{ $item['usuario'] }}</th>
                            <td data-label="Acción" class="px-4 py-3 font-semibold text-unefa-blue">{{ $item['accion'] }}</td>
                            <td data-label="Detalle" class="px-4 py-3 text-text-secondary">{{ $item['detalle'] }}</td>
                            <td data-label="Dirección IP" class="px-4 py-3 font-mono text-text-secondary">{{ $item['ip'] }}</td>
                            <td data-label="Fecha y Hora" class="px-4 py-3 text-right font-mono text-text-muted whitespace-nowrap">{{ $item['fecha'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.dashboard.table-pagination', ['perPage' => 4, 'ariaLabel' => 'Paginación de bitácora'])
    </div>

    {{-- Panel 2: Intentos fallidos (failed_attempt) --}}
    <div id="saFailedAttemptsPanel" role="tabpanel" aria-labelledby="saFailedAttemptsTab" hidden class="hidden">
        <div class="coord-header-bar px-5 py-4 border-b border-border-primary">
            <div class="min-w-0">
                <h2 id="saFailedAttemptsTitle" class="text-base font-extrabold text-unefa-navy">Registro de Intentos Fallidos</h2>
                <p class="text-xs text-text-muted mt-0.5">Monitoreo de accesos denegados por credenciales o PIN incorrecto.</p>
            </div>
            <div class="coord-header-actions">
                <span class="px-2.5 py-1 rounded-full bg-[#ffdad6] text-[#93000a] text-xs font-extrabold whitespace-nowrap">Solo lectura</span>
            </div>
        </div>

        <div class="coord-table-wrap" tabindex="0" role="region" aria-labelledby="saFailedAttemptsTitle">
            <table class="coord-table text-left text-xs">
                <caption class="sr-only">Intentos fallidos de autenticación</caption>
                <thead class="bg-bg-secondary text-text-muted uppercase font-bold">
                    <tr>
                        <th scope="col" class="px-4 py-3">Identificador</th>
                        <th scope="col" class="px-4 py-3">Tipo de Intento</th>
                        <th scope="col" class="px-4 py-3">Dirección IP</th>
                        <th scope="col" class="px-4 py-3 text-right">Fecha y Hora</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-primary">
                    @foreach($intentosFallidos as $att)
                        <tr>
                            <th scope="row" class="px-4 py-3 font-mono font-bold text-unefa-navy">{{ $att['identificador'] }}</th>
                            <td data-label="Tipo" class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full bg-[#ffdad6] text-[#93000a] font-extrabold">{{ $att['tipo'] }}</span>
                            </td>
                            <td data-label="Dirección IP" class="px-4 py-3 font-mono text-text-secondary">{{ $att['ip'] }}</td>
                            <td data-label="Fecha y Hora" class="px-4 py-3 text-right font-mono text-text-muted whitespace-nowrap">{{ $att['fecha'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.dashboard.table-pagination', ['perPage' => 4, 'ariaLabel' => 'Paginación de intentos fallidos'])
    </div>
</section>
