{{-- Validación de fotos 3:4, expedientes y emisión de carnets por rol --}}
@php
    $solicitudesCarnet = [
        ['nombre' => 'Carlos Eduardo González', 'cedula' => 'V-28.450.129', 'rol' => 'Estudiante', 'documento' => 'Planilla y Foto 3:4', 'estado' => 'Pendiente', 'clase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
        ['nombre' => 'María Alejandra Ruiz', 'cedula' => 'V-29.112.405', 'rol' => 'Estudiante', 'documento' => 'Foto Oficial 3:4', 'estado' => 'Aprobado', 'clase' => 'bg-unefa-green/10 text-[#047857]'],
        ['nombre' => 'Elena Carolina Rivas', 'cedula' => 'V-14.230.890', 'rol' => 'Docente', 'documento' => 'Credencial Docente', 'estado' => 'Pendiente', 'clase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Carnetización y Expedientes',
    'descripcion' => 'Aprobación de fotografías 3:4, documentos consignados y emisión de carnets con QR permanente.',
    'fecha' => 'Periodo Académico 2026-II',
])

<section class="grid grid-cols-1 md:grid-cols-3 gap-4">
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

<section class="bg-white rounded-2xl border border-border-primary shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-sm font-black text-unefa-navy">Bandeja de Validación Documental y Carnet</h2>
            <p class="text-xs text-text-muted">Revisa recaudos consignados y autoriza la emisión del carnet digital QR.</p>
        </div>
        <button type="button" class="px-3.5 py-2 rounded-lg bg-unefa-navy text-white text-xs font-extrabold">
            Emitir Lote Aprobado
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead class="bg-bg-secondary text-text-muted uppercase font-bold">
                <tr>
                    <th class="px-4 py-3">Usuario</th>
                    <th class="px-4 py-3">Cédula</th>
                    <th class="px-4 py-3">Rol Solicitado</th>
                    <th class="px-4 py-3">Recaudo</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-primary">
                @foreach ($solicitudesCarnet as $item)
                    <tr>
                        <td class="px-4 py-3 font-bold text-unefa-navy">{{ $item['nombre'] }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $item['cedula'] }}</td>
                        <td class="px-4 py-3">{{ $item['rol'] }}</td>
                        <td class="px-4 py-3">{{ $item['documento'] }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-1 rounded-full font-extrabold {{ $item['clase'] }}">{{ $item['estado'] }}</span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-1">
                            <button type="button" class="px-2.5 py-1 rounded-lg bg-unefa-green/10 text-[#047857] font-bold">Aprobar</button>
                            <button type="button" class="px-2.5 py-1 rounded-lg bg-unefa-red/10 text-unefa-red font-bold">Rechazar</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>