{{-- Consulta de solo lectura de bitácora del sistema (audit_log) e intentos fallidos (failed_attempt) --}}
@include('partials.dashboard.coord-responsive-styles')

@php
    $bitacora = [
        ['usuario' => 'Gral. Rafael Mendoza', 'accion' => 'Consulta de indicadores', 'detalle' => 'Visualización del resumen institucional por carrera', 'ip' => '190.72.14.80', 'fecha' => '2026-12-16 10:15:22'],
        ['usuario' => 'Dr. Marcos Peña', 'accion' => 'Validación documental', 'detalle' => 'Aprobación de fotografía 3:4 de estudiante V-29.112.405', 'ip' => '190.72.14.84', 'fecha' => '2026-12-16 09:42:08'],
        ['usuario' => 'Prof. Elena Rivas', 'accion' => 'Apertura de sesión de clase', 'detalle' => 'Inicio de clase en sección 01S-2610-D1', 'ip' => '190.72.14.88', 'fecha' => '2026-12-16 08:45:03'],
        ['usuario' => 'Administrador TI', 'accion' => 'Respaldo de base de datos', 'detalle' => 'Generación automática de copia de respaldo diaria', 'ip' => '127.0.0.1', 'fecha' => '2026-12-16 04:00:01'],
    ];

    $intentosFallidos = [
        ['ip' => '186.94.22.14', 'tipo' => 'Inicio de sesión', 'identificador' => 'V-28.901.112', 'fecha' => '2026-12-16 10:08:41'],
        ['ip' => '190.72.14.88', 'tipo' => 'Validación de PIN', 'identificador' => 'V-14.230.890', 'fecha' => '2026-12-16 09:19:15'],
        ['ip' => '45.182.9.201', 'tipo' => 'Inicio de sesión', 'identificador' => 'admin', 'fecha' => '2026-12-15 23:47:50'],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Auditoría y Bitácora del Sistema',
    'descripcion' => 'Registro histórico de acciones relevantes e intentos fallidos de autenticación (consulta de solo lectura).',
    'fecha' => 'Solo Lectura',
])

{{-- Bitácora de eventos (audit_log) --}}
<section aria-labelledby="saAuditLogTitle" class="bg-white rounded-xl border-[1.5px] border-border-primary shadow-panel overflow-hidden">
    <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="saAuditLogTitle" class="text-base font-extrabold text-unefa-navy">Bitácora de Eventos del Sistema</h2>
            <p class="text-xs text-text-muted mt-0.5">Trazabilidad inmutable de operaciones ejecutadas por los usuarios.</p>
        </div>
        <span class="px-2.5 py-1 rounded-full bg-bg-tertiary text-unefa-blue text-xs font-extrabold">Solo lectura</span>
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
</section>

{{-- Intentos fallidos (failed_attempt) --}}
<section aria-labelledby="saFailedAttemptsTitle" class="bg-white rounded-xl border-[1.5px] border-border-primary shadow-panel overflow-hidden">
    <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="saFailedAttemptsTitle" class="text-base font-extrabold text-unefa-navy">Registro de Intentos Fallidos</h2>
            <p class="text-xs text-text-muted mt-0.5">Monitoreo de accesos denegados por credenciales o PIN incorrecto.</p>
        </div>
        <span class="px-2.5 py-1 rounded-full bg-[#ffdad6] text-[#93000a] text-xs font-extrabold">Solo lectura</span>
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
</section>
