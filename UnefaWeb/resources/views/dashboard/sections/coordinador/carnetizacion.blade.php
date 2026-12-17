{{-- Validación de fotos 3:4 y documentos (document_registration) y emisión de carnets (user_role) --}}
@php
    $solicitudesCarnet = [
        ['id' => 201, 'nombre' => 'Carlos Eduardo González', 'cedula' => 'V-28.450.129', 'rol' => 'Estudiante', 'file_type' => 'Foto 3:4 / Planilla', 'file_name' => 'foto_28450129.jpg', 'status' => 'Pending', 'status_label' => 'Pendiente', 'clase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
        ['id' => 202, 'nombre' => 'María Alejandra Ruiz', 'cedula' => 'V-29.112.405', 'rol' => 'Estudiante', 'file_type' => 'Foto Oficial 3:4', 'file_name' => 'foto_29112405.jpg', 'status' => 'Approved', 'status_label' => 'Aprobado', 'clase' => 'bg-[#d1fae5] text-[#065f46]'],
        ['id' => 203, 'nombre' => 'Elena Carolina Rivas', 'cedula' => 'V-14.230.890', 'rol' => 'Docente', 'file_type' => 'Foto 3:4 Institucional', 'file_name' => 'foto_14230890.jpg', 'status' => 'Pending', 'status_label' => 'Pendiente', 'clase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
        ['id' => 204, 'nombre' => 'Luis Fernando Morales', 'cedula' => 'V-27.890.341', 'rol' => 'Estudiante', 'file_type' => 'Planilla CINU', 'file_name' => 'planilla_27890341.pdf', 'status' => 'Pending', 'status_label' => 'Pendiente', 'clase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
        ['id' => 205, 'nombre' => 'Sofía Gabriela León', 'cedula' => 'V-29.552.109', 'rol' => 'Estudiante', 'file_type' => 'Foto Oficial 3:4', 'file_name' => 'foto_29552109.jpg', 'status' => 'Approved', 'status_label' => 'Aprobado', 'clase' => 'bg-[#d1fae5] text-[#065f46]'],
        ['id' => 206, 'nombre' => 'Juan Carlos Blanco', 'cedula' => 'V-12.345.678', 'rol' => 'Docente', 'file_type' => 'Foto 3:4 Institucional', 'file_name' => 'foto_12345678.jpg', 'status' => 'Pending', 'status_label' => 'Pendiente', 'clase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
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

        <div class="coord-header-actions">
            {{-- TODO(backend): conectar a endpoint que asigna credential_number, credential_issued_at y credential_expires_at en user_role --}}
            <form method="POST" action="{{ route('coordinador.carnetizacion.emitir-lote') }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg bg-unefa-navy text-white text-xs font-extrabold cursor-pointer hover:bg-unefa-navy-soft whitespace-nowrap">
                    Emitir Lote Aprobado
                </button>
            </form>
        </div>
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
                                <button
                                    type="button"
                                    data-open-coord-review
                                    data-doc-id="{{ $item['id'] }}"
                                    data-doc-user="{{ $item['nombre'] }} ({{ $item['cedula'] }})"
                                    data-doc-detail="{{ $item['file_type'] }} · {{ $item['file_name'] }}"
                                    class="min-h-[2.5rem] px-3.5 py-1.5 rounded-lg bg-unefa-navy text-white font-bold cursor-pointer hover:bg-unefa-navy-soft"
                                >
                                    Revisar
                                </button>
                            @else
                                <span class="font-mono text-[0.7rem] text-[#047857] font-bold">Revisado</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.dashboard.table-pagination', ['perPage' => 4, 'ariaLabel' => 'Paginación de expedientes'])
</section>

{{-- Modal: Revisión de documento y fotografía 3:4 --}}
<dialog
    id="coordReviewDocDialog"
    closedby="any"
    aria-labelledby="reviewDocTitle"
    class="m-auto w-[min(92vw,28rem)] rounded-xl border-2 border-unefa-navy bg-white p-6 text-text-primary shadow-2xl"
>
    <div class="flex items-start justify-between gap-4 pb-3 border-b border-border-primary">
        <div>
            <h2 id="reviewDocTitle" class="text-lg font-black text-unefa-navy">Validación de Expediente</h2>
            <p id="reviewDocUser" class="text-xs font-bold text-unefa-blue mt-0.5"></p>
            <p id="reviewDocDetail" class="text-xs text-text-muted mt-0.5"></p>
        </div>
        <button type="button" data-close-dialog="coordReviewDocDialog" aria-label="Cerrar ventana" class="text-xl font-bold text-text-muted hover:text-unefa-navy bg-transparent border-0 cursor-pointer">×</button>
    </div>

    {{-- TODO(backend): persistir status y observations en document_registration --}}
    <form method="POST" action="{{ route('coordinador.carnetizacion.revisar') }}" class="mt-4 flex flex-col gap-4 text-xs">
        @csrf
        <input type="hidden" id="reviewDocId" name="document_id" value="">
        <div>
            <label for="reviewDocObs" class="block font-bold text-text-secondary mb-1">Observaciones de revisión (opcional al aprobar, recomendada al rechazar)</label>
            <textarea
                id="reviewDocObs"
                name="observations"
                rows="3"
                maxlength="500"
                placeholder="Indica el motivo si el recaudo o la fotografía 3:4 requiere correcciones..."
                class="w-full rounded-lg border border-border-primary px-3 py-2 bg-white"
            ></textarea>
        </div>

        <div class="coord-form-actions pt-2 border-t border-border-primary">
            <button type="button" data-close-dialog="coordReviewDocDialog" class="min-h-[2.75rem] px-4 py-2 rounded-lg bg-white border border-border-primary text-unefa-navy font-bold cursor-pointer hover:bg-bg-secondary">
                Cancelar
            </button>
            <button type="submit" name="status" value="Rejected" class="min-h-[2.75rem] px-4 py-2 rounded-lg bg-[#ffdad6] text-[#93000a] font-extrabold cursor-pointer hover:bg-unefa-red hover:text-white">
                Rechazar
            </button>
            <button type="submit" name="status" value="Approved" class="min-h-[2.75rem] px-4 py-2 rounded-lg bg-unefa-navy text-white font-extrabold cursor-pointer hover:bg-unefa-navy-soft">
                Aprobar
            </button>
        </div>
    </form>
</dialog>
