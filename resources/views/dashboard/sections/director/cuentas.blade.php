{{-- Cuentas y Matrícula — solo pestañas: Consolidado por Carrera + Cobertura de Coordinadores --}}
@php
    $rol = $rol ?? 'director';

    $director         = $director ?? [];
    $periodo          = $periodo ?? ['id' => null, 'nombre' => '', 'is_active' => false, 'secciones_activas' => 0, 'tiene_actividad' => false];
    $metricas         = $metricas ?? [];
    $carreras         = $carreras ?? [];
    $catalogoCarreras = $catalogo_carreras ?? [];

    $carrerasSinCoordinador = 0;
    foreach ($catalogoCarreras as $c) {
        $coord = (string) ($c['coordinador'] ?? '');
        if ($coord === '' || $coord === 'Sin coordinador asignado' || $coord === 'Sin asignar') {
            $carrerasSinCoordinador++;
        }
    }
    $carrerasConCoordinador = count($catalogoCarreras) - $carrerasSinCoordinador;

    $periodoNombre = (string) ($periodo['nombre'] ?? '') ?: 'Sin período activo';
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Cuentas y Matrícula',
    'descripcion' => 'Estado consolidado de carreras y cobertura de coordinadores.',
    'fecha' => 'Período ' . $periodoNombre,
])

{{-- Consolidado institucional con 2 pestañas --}}
<section data-tabs aria-label="Consolidado institucional de cuentas" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden mt-5">
    <div role="tablist" aria-label="Vistas de control institucional" class="unefa-tablist unefa-tablist-2">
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
            id="dirCoverageTab"
            role="tab"
            aria-selected="false"
            aria-controls="dirCoveragePanel"
            tabindex="-1"
            class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
        >
            Cobertura de Coordinadores
        </button>
    </div>

    {{-- Panel 1: Consolidado por Carrera --}}
    <div id="dirCareersPanel" role="tabpanel" aria-labelledby="dirCareersTab">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <h2 id="dirCareersTitle" class="text-base font-extrabold text-unefa-navy">Consolidado por Carrera</h2>
            <span class="text-xs font-bold text-text-muted">{{ count($carreras) }} carreras</span>
        </div>
        <div class="coord-panel-body coord-table-wrap" tabindex="0" role="region" aria-labelledby="dirCareersTitle">
            @if(count($carreras) === 0)
                <div class="p-6 text-center text-xs font-semibold text-text-muted">
                    No hay carreras con actividad en el período actual.
                </div>
            @else
                <table class="coord-table text-left text-xs">
                    <caption class="sr-only">Indicadores globales por carrera</caption>
                    <thead>
                        <tr class="bg-bg-secondary border-b border-border-primary text-[0.7rem] font-extrabold uppercase tracking-wider text-text-muted">
                            <th scope="col" class="py-3 px-4">Código</th>
                            <th scope="col" class="py-3 px-4">Carrera</th>
                            <th scope="col" class="py-3 px-4">Coordinador</th>
                            <th scope="col" class="py-3 px-4">Est.</th>
                            <th scope="col" class="py-3 px-4">Doc.</th>
                            <th scope="col" class="py-3 px-4">Sec.</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach($carreras as $carrera)
                            @php
                                $coord = (string) ($carrera['coordinador'] ?? '');
                                $tieneCoord = $coord !== '' && $coord !== 'Sin coordinador asignado' && $coord !== 'Sin asignar';
                                $coordActivo = (bool) ($carrera['coordinador_activo'] ?? false);
                            @endphp
                            <tr>
                                <th scope="row" class="py-3 px-4 font-mono font-bold text-unefa-blue">{{ $carrera['codigo'] ?? '—' }}</th>
                                <td data-label="Carrera" class="py-3 px-4 font-semibold text-unefa-navy">{{ $carrera['nombre'] ?? '—' }}</td>
                                <td data-label="Coordinador" class="py-3 px-4">
                                    @if($tieneCoord)
                                        <span class="font-semibold text-text-secondary">{{ $coord }}</span>
                                        @if($coordActivo)
                                            <span class="ml-1 inline-block w-2 h-2 rounded-full bg-emerald-500" title="Activo"></span>
                                        @else
                                            <span class="ml-1 inline-block w-2 h-2 rounded-full bg-amber-500" title="Inactivo"></span>
                                        @endif
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-[#ffdad6] text-[#93000a] font-bold">Sin asignar</span>
                                    @endif
                                </td>
                                <td data-label="Estudiantes" class="py-3 px-4 font-mono font-bold">{{ (int) ($carrera['alumnos'] ?? 0) }}</td>
                                <td data-label="Docentes" class="py-3 px-4 font-mono font-bold">{{ (int) ($carrera['docentes'] ?? 0) }}</td>
                                <td data-label="Secciones" class="py-3 px-4 font-mono font-bold">{{ (int) ($carrera['secciones'] ?? 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    {{-- Panel 2: Cobertura de Coordinadores --}}
    <div id="dirCoveragePanel" role="tabpanel" aria-labelledby="dirCoverageTab" hidden class="hidden">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <h2 id="dirCoverageTitle" class="text-base font-extrabold text-unefa-navy">Cobertura de Coordinadores</h2>
            <span class="px-2.5 py-1 rounded-full text-xs font-extrabold {{ $carrerasSinCoordinador > 0 ? 'bg-amber-100 text-amber-800' : 'bg-[#d1fae5] text-[#065f46]' }}">
                {{ $carrerasSinCoordinador }} sin asignar · {{ $carrerasConCoordinador }} asignadas
            </span>
        </div>
        <div class="coord-panel-body coord-table-wrap" tabindex="0" role="region" aria-labelledby="dirCoverageTitle">
            @if(count($catalogoCarreras) === 0)
                <div class="p-6 text-center text-xs font-semibold text-text-muted">
                    No hay carreras registradas en el sistema.
                </div>
            @else
                <table class="coord-table text-left text-xs">
                    <caption class="sr-only">Cobertura de coordinadores por carrera</caption>
                    <thead>
                        <tr class="bg-bg-secondary border-b border-border-primary text-[0.7rem] font-extrabold uppercase tracking-wider text-text-muted">
                            <th scope="col" class="py-3 px-4">Código</th>
                            <th scope="col" class="py-3 px-4">Carrera</th>
                            <th scope="col" class="py-3 px-4">Coordinador</th>
                            <th scope="col" class="py-3 px-4 text-right">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach($catalogoCarreras as $carrera)
                            @php
                                $coord = (string) ($carrera['coordinador'] ?? '');
                                $tieneCoord = $coord !== '' && $coord !== 'Sin coordinador asignado' && $coord !== 'Sin asignar';
                                $coordActivo = (bool) ($carrera['coordinador_activo'] ?? false);
                            @endphp
                            <tr>
                                <th scope="row" class="py-3 px-4 font-mono font-bold text-unefa-blue">{{ $carrera['codigo'] ?? '—' }}</th>
                                <td data-label="Carrera" class="py-3 px-4 font-semibold text-unefa-navy">{{ $carrera['nombre'] ?? '—' }}</td>
                                <td data-label="Coordinador" class="py-3 px-4">
                                    @if($tieneCoord)
                                        <span class="font-semibold text-text-secondary">{{ $coord }}</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-[#ffdad6] text-[#93000a] font-bold">Sin asignar</span>
                                    @endif
                                </td>
                                <td data-label="Estado" class="py-3 px-4 text-right">
                                    @if($tieneCoord && $coordActivo)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#d1fae5] text-[#065f46] font-extrabold">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                            Activo
                                        </span>
                                    @elseif($tieneCoord && !$coordActivo)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-extrabold">
                                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                            Inactivo
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 font-extrabold">
                                            Pendiente
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</section>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-tabs]').forEach(function (container) {
        var tablist = container.querySelector('[role="tablist"]');
        if (!tablist) return;

        var tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));
        var panels = Array.from(container.querySelectorAll('[role="tabpanel"]'));

        function activate(tab) {
            tabs.forEach(function (t) {
                var selected = t === tab;
                t.setAttribute('aria-selected', selected ? 'true' : 'false');
                t.setAttribute('tabindex', selected ? '0' : '-1');
                t.classList.toggle('text-unefa-navy', selected);
                t.classList.toggle('text-text-muted', !selected);
            });

            panels.forEach(function (panel) {
                var isTarget = panel.id === tab.getAttribute('aria-controls');
                if (isTarget) {
                    panel.removeAttribute('hidden');
                    panel.classList.remove('hidden');
                } else {
                    panel.setAttribute('hidden', '');
                    panel.classList.add('hidden');
                }
            });
        }

        var initialTab = tabs.find(function (t) { return t.getAttribute('aria-selected') === 'true'; }) || tabs[0];
        if (initialTab) activate(initialTab);

        tabs.forEach(function (tab, idx) {
            tab.addEventListener('click', function () { activate(tab); });
            tab.addEventListener('keydown', function (e) {
                var next = null;
                if (e.key === 'ArrowRight') next = tabs[(idx + 1) % tabs.length];
                if (e.key === 'ArrowLeft') next = tabs[(idx - 1 + tabs.length) % tabs.length];
                if (e.key === 'Home') next = tabs[0];
                if (e.key === 'End') next = tabs[tabs.length - 1];
                if (next) {
                    e.preventDefault();
                    activate(next);
                    next.focus();
                }
            });
        });
    });
});
</script>
@endpush