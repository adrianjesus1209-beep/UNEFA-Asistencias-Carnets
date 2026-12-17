{{-- Gestión de respaldos del sistema (permiso system.backup; sin descargas simuladas) --}}
@php
    $respaldos = [
        ['archivo' => 'respaldo_unefa_2026_12_16_0400.sql.gz', 'fecha' => '2026-12-16 04:00:01', 'tamano' => '18.4 MB', 'origen' => 'Automático diario', 'estado' => 'Verificado'],
        ['archivo' => 'respaldo_unefa_2026_12_15_0400.sql.gz', 'fecha' => '2026-12-15 04:00:02', 'tamano' => '18.1 MB', 'origen' => 'Automático diario', 'estado' => 'Verificado'],
        ['archivo' => 'respaldo_unefa_2026_12_14_1630.sql.gz', 'fecha' => '2026-12-14 16:30:14', 'tamano' => '17.9 MB', 'origen' => 'Manual Soporte TI', 'estado' => 'Verificado'],
        ['archivo' => 'respaldo_unefa_2026_12_13_0400.sql.gz', 'fecha' => '2026-12-13 04:00:00', 'tamano' => '17.8 MB', 'origen' => 'Automático diario', 'estado' => 'Verificado'],
        ['archivo' => 'respaldo_unefa_2026_12_12_0400.sql.gz', 'fecha' => '2026-12-12 04:00:03', 'tamano' => '17.6 MB', 'origen' => 'Automático diario', 'estado' => 'Verificado'],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Respaldos del Sistema',
    'descripcion' => 'Generación, verificación y descarga directa de copias de seguridad de la base de datos institucional.',
    'fecha' => 'Respaldo Verificado',
])

<section aria-labelledby="saBackupsTableTitle" class="bg-white rounded-xl border-[1.5px] border-border-primary shadow-panel overflow-hidden">
    <div class="coord-header-bar px-5 py-4 border-b border-border-primary">
        <div class="min-w-0">
            <h2 id="saBackupsTableTitle" class="text-base font-extrabold text-unefa-navy">Copias de Seguridad Disponibles</h2>
            <p class="text-xs text-text-muted mt-0.5">Ejecuta un nuevo respaldo o descarga un archivo existente desde el servidor autorizado.</p>
        </div>

        <div class="coord-header-actions">
            {{-- TODO(backend): permiso system.backup — generar respaldo real de la base de datos y registrar evento en audit_log --}}
            <form method="POST" action="{{ route('super-admin.respaldos.ejecutar') }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg bg-unefa-navy text-white text-xs font-extrabold cursor-pointer hover:bg-unefa-navy-soft whitespace-nowrap">
                    Generar Respaldo Ahora
                </button>
            </form>
        </div>
    </div>

    <div class="coord-table-wrap" tabindex="0" role="region" aria-labelledby="saBackupsTableTitle">
        <table class="coord-table text-left text-xs">
            <caption class="sr-only">Listado de respaldos disponibles en el servidor</caption>
            <thead class="bg-bg-secondary text-text-muted uppercase font-bold">
                <tr>
                    <th scope="col" class="px-4 py-3">Archivo</th>
                    <th scope="col" class="px-4 py-3">Fecha de Creación</th>
                    <th scope="col" class="px-4 py-3">Tamaño</th>
                    <th scope="col" class="px-4 py-3">Origen</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                    <th scope="col" class="px-4 py-3 text-right">Descarga</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-primary">
                @foreach($respaldos as $respaldo)
                    <tr>
                        <th scope="row" class="px-4 py-3 font-mono font-bold text-unefa-navy">{{ $respaldo['archivo'] }}</th>
                        <td data-label="Fecha" class="px-4 py-3 font-mono text-text-secondary whitespace-nowrap">{{ $respaldo['fecha'] }}</td>
                        <td data-label="Tamaño" class="px-4 py-3 font-mono font-bold">{{ $respaldo['tamano'] }}</td>
                        <td data-label="Origen" class="px-4 py-3 text-text-secondary">{{ $respaldo['origen'] }}</td>
                        <td data-label="Estado" class="px-4 py-3">
                            <span class="px-2.5 py-1 rounded-full bg-[#d1fae5] text-[#065f46] font-extrabold">{{ $respaldo['estado'] }}</span>
                        </td>
                        <td data-label="Descarga" class="coord-cell-actions px-4 py-3 text-right">
                            {{-- TODO(backend): permiso system.backup — servir descarga real del archivo desde almacenamiento seguro --}}
                            <a
                                href="{{ route('super-admin.respaldos.descargar', ['archivo' => $respaldo['archivo']]) }}"
                                class="inline-flex items-center justify-center min-h-[2.5rem] px-3 py-1.5 rounded-lg bg-unefa-navy text-white font-bold no-underline hover:bg-unefa-navy-soft"
                            >
                                Descargar
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.dashboard.table-pagination', ['perPage' => 4, 'ariaLabel' => 'Paginación de respaldos'])
</section>
