{{-- Validación de fotos 3:4 y documentos (document_registration) y emisión de carnets (user_role) --}}
@include('partials.dashboard.coord-responsive-styles')

@php
    $solicitudesCarnet = [
        ['id' => 201, 'nombre' => 'Carlos Eduardo González', 'cedula' => 'V-28.450.129', 'rol' => 'Estudiante', 'file_type' => 'Foto 3:4 / Planilla', 'file_name' => 'foto_28450129.jpg', 'status' => 'Pending', 'status_label' => 'Pendiente', 'clase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
        ['id' => 202, 'nombre' => 'María Alejandra Ruiz', 'cedula' => 'V-29.112.405', 'rol' => 'Estudiante', 'file_type' => 'Foto Oficial 3:4', 'file_name' => 'foto_29112405.jpg', 'status' => 'Approved', 'status_label' => 'Aprobado', 'clase' => 'bg-[#d1fae5] text-[#065f46]'],
        ['id' => 203, 'nombre' => 'Elena Carolina Rivas', 'cedula' => 'V-14.230.890', 'rol' => 'Docente', 'file_type' => 'Foto 3:4 Institucional', 'file_name' => 'foto_14230890.jpg', 'status' => 'Pending', 'status_label' => 'Pendiente', 'clase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Carnetización y Expedientes',
    'descripcion' => 'Validación de fotografías 3:4, documentos consignados y emisión de carnets con QR institucional.',
    'fecha' => 'Periodo Académico 2026-II',
])

<section aria-label="Resumen de carnetización" class="coord-kpi-grid-3">
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Fotos por Validar',
        'valor' => '14',
        'subtitulo' => 'Pendientes de revisión 3:4',
        'borde' => 'border-t-unefa-gold',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Expedientes Aprobados',
        'valor' => '186',
        'subtitulo' => 'Documentación verificada',
        'borde' => 'border-t-unefa-green',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Carnets Emitidos',
        'valor' => '210',
        'subtitulo' => 'Serial único activo por rol',
        'borde' => 'border-t-unefa-blue',
        'tamanoValor' => 'text-2xl',
    ])
</section>

<section aria-labelledby="coordDocsTitle" class="bg-white rounded-xl border-[1.5px] border-border-primary shadow-panel overflow-hidden">
    <div class="coord-header-bar px-5 py-4 border-b border-border-primary">
        <div class="min-w-0">
            <h2 id="coordDocsTitle" class="text-base font-extrabold text-unefa-navy">Bandeja de Validación Documental y Carnet</h2>
            <p class="text-xs text-text-muted mt-0.5">Revisa los recaudos consignados y autoriza la emisión del carnet digital QR.</p>
        </div>

        {{-- TODO(backend): conectar a endpoint que asigna credential_number, credential_issued_at y credential_expires_at en user_role --}}
        <form method="POST" action="{{ route('coordinador.carnetizacion.emitir-lote') }}">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-lg bg-unefa-navy text-white text-xs font-extrabold cursor-pointer hover:bg-unefa-navy-soft whitespace-nowrap">
                Emitir Lote Aprobado
            </button>
        </form>
    </div>

    <div class="coord-table-wrap" tabindex="0" role="region" aria-labelledby="coordDocsTitle">
        <table class="coord-table text-left text-xs">
            <caption class="sr-only">Solicitudes de validación documental y emisión de carnet</caption>
            <thead class="bg-bg-secondary text-text-muted uppercase font-bold">
                <tr>
                    <th scope="col" class="px-4 py-3">Usuario</th>
                    <th scope="col" class="px-4 py-3">Cédula</th>
                    <th scope="col" class="px-4 py-3">Rol</th>
                    <th scope="col" class="px-4 py-3">Documento</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                    <th scope="col" class="px-4 py-3 text-right">Revisión</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-primary">
                @foreach ($solicitudesCarnet as $item)
                    <tr>
                        <th scope="row" class="px-4 py-3 font-bold text-unefa-navy">{{ $item['nombre'] }}</th>
                        <td data-label="Cédula" class="px-4 py-3 font-mono text-text-secondary">{{ $item['cedula'] }}</td>
                        <td data-label="Rol" class="px-4 py-3">{{ $item['rol'] }}</td>
                        <td data-label="Documento" class="px-4 py-3">
                            <div>
                                <span class="block font-semibold text-unefa-navy">{{ $item['file_type'] }}</span>
                                <span class="block font-mono text-[0.68rem] text-text-muted">{{ $item['file_name'] }}</span>
                            </div>
                        </td>
                        <td data-label="Estado" class="px-4 py-3">
                            <span class="px-2.5 py-1 rounded-full font-extrabold {{ $item['clase'] }}">{{ $item['status_label'] }}</span>
                        </td>
                        <td data-label="Revisión" class="coord-cell-actions px-4 py-3 text-right">
                            @if($item['status'] === 'Pending')
                                {{-- TODO(backend): persistir status y observations en document_registration --}}
                                <form method="POST" action="{{ route('coordinador.carnetizacion.revisar') }}" class="coord-action-form inline-flex flex-wrap items-center justify-end gap-1.5">
                                    @csrf
                                    <input type="hidden" name="document_id" value="{{ $item['id'] }}">
                                    <input
                                        type="text"
                                        name="observations"
                                        placeholder="Observación (opcional)"
                                        aria-label="Observaciones para {{ $item['nombre'] }}"
                                        class="w-40 min-h-[2.5rem] rounded-lg border border-border-primary px-2.5 py-1 text-xs bg-white"
                                    >
                                    <button type="submit" name="status" value="Approved" class="min-h-[2.5rem] px-3 py-1 rounded-lg bg-[#d1fae5] text-[#065f46] font-bold cursor-pointer hover:bg-unefa-green hover:text-white">
                                        Aprobar
                                    </button>
                                    <button type="submit" name="status" value="Rejected" class="min-h-[2.5rem] px-3 py-1 rounded-lg bg-[#ffdad6] text-[#93000a] font-bold cursor-pointer hover:bg-unefa-red hover:text-white">
                                        Rechazar
                                    </button>
                                </form>
                            @else
                                <span class="font-mono text-[0.7rem] text-[#047857] font-bold">Revisado</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
