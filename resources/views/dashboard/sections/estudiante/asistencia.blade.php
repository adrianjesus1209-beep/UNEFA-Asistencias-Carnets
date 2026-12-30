{{-- Seccion Historial de Asistencia --}}
<div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl sm:text-[1.75rem] font-black tracking-tight text-unefa-navy">Historial de Asistencia por Asignatura</h1>
        <p class="text-sm text-text-muted mt-1">Seguimiento de porcentajes acumulados por asignatura en el período activo.</p>
    </div>
</div>

{{-- KPIs reales del backend --}}
<section aria-label="Indicadores de asistencia del periodo" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Asistencia Global',
        'valor' => $metricas['asistencia_global_texto'] ?? '0.0%',
        'subtitulo' => ($metricas['asistencia_global'] ?? 0) >= 75 ? 'Meta cumplida (mín. 75%)' : 'En observación (mín. 75%)',
        'subtituloClase' => ($metricas['asistencia_global'] ?? 0) >= 75 ? 'font-bold text-[#047857]' : 'font-bold text-amber-700',
        'borde' => ($metricas['asistencia_global'] ?? 0) >= 75 ? 'border-t-unefa-green' : 'border-t-unefa-goldDark',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Materias Inscritas',
        'valor' => $metricas['materias_inscritas'] ?? '0',
        'subtitulo' => $periodo['nombre'] ?? 'Sin período',
        'borde' => 'border-t-unefa-navy',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Semestre',
        'valor' => $estudiante['semestre_ordinal'] ?? '—',
        'subtitulo' => $estudiante['carrera'] ?? '',
        'borde' => 'border-t-unefa-gold',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Condición',
        'valor' => ($metricas['es_solvente'] ?? false) ? 'Solvente' : 'Observación',
        'subtitulo' => ($metricas['es_solvente'] ?? false) ? 'Cumple asistencia mínima' : 'Revisar asistencia',
        'borde' => 'border-t-unefa-red',
    ])
</section>

{{-- Resumen por asignatura desde el backend --}}
<div class="grid grid-cols-1 lg:grid-cols-[4.5fr_7.5fr] gap-6 items-start">
    <section aria-labelledby="subjectListTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-border-primary">
            <h2 id="subjectListTitle" class="text-base font-extrabold text-unefa-navy">Resumen por Asignatura</h2>
            <p class="text-xs text-text-muted mt-0.5">
                Porcentaje acumulado en el período {{ $periodo['nombre'] ?? 'actual' }}.
            </p>
        </div>

        <div id="subjectProgressList" class="divide-y divide-border-subtle" role="tablist" aria-label="Asignaturas inscritas">
            @forelse($asignaturas ?? [] as $asig)
                <button
                    type="button"
                    role="tab"
                    aria-selected="false"
                    class="subject-item w-full text-left px-5 py-4 hover:bg-bg-secondary focus:bg-bg-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-unefa-blue transition-colors cursor-pointer"
                    data-section-id="{{ $asig['section_id'] }}"
                    data-codigo="{{ $asig['codigo'] }}"
                    data-nombre="{{ $asig['nombre'] }}"
                    data-seccion="{{ $asig['seccion'] }}"
                    data-profesor="{{ $asig['profesor'] }}"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-mono text-[0.7rem] font-bold text-unefa-blue">{{ $asig['codigo'] }}</p>
                            <p class="text-sm font-extrabold text-unefa-navy">{{ $asig['nombre'] }}</p>
                            <p class="text-xs text-text-muted">{{ $asig['seccion'] }} · {{ $asig['profesor'] }}</p>
                        </div>
                        @include('partials.dashboard.status-badge', [
                            'texto' => $asig['porcentaje'] . '%',
                            'variante' => $asig['estado'],
                        ])
                    </div>
                    <div class="mt-2 h-2 w-full rounded-full bg-bg-tertiary overflow-hidden">
                        <div class="h-full {{ $asig['barra'] }}" style="width: {{ $asig['porcentaje'] }}%;"></div>
                    </div>
                    <p class="mt-1 text-xs font-bold {{ $asig['texto'] }}">{{ $asig['asistidas'] }}</p>
                </button>
            @empty
                <div class="px-5 py-6 text-center text-sm text-text-muted">
                    No hay asignaturas inscritas en el período actual.
                </div>
            @endforelse
        </div>
    </section>

    <section aria-labelledby="detailHeading" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-border-primary">
            <h2 id="detailHeading" class="text-base font-extrabold text-unefa-navy">Detalle de Sesiones</h2>
            <p id="detailSubheading" class="text-xs font-mono text-text-muted mt-0.5">
                Selecciona una asignatura para ver el historial de sesiones.
            </p>
        </div>

        <div tabindex="0" role="region" aria-labelledby="detailHeading" class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <caption class="sr-only">Registro de sesiones de clase de la asignatura seleccionada</caption>
                <thead>
                    <tr class="bg-bg-secondary border-b border-border-primary text-[0.72rem] font-extrabold uppercase tracking-wider text-text-muted">
                        <th scope="col" class="py-3 px-4">Fecha</th>
                        <th scope="col" class="py-3 px-4">Modalidad</th>
                        <th scope="col" class="py-3 px-4">Estado</th>
                        <th scope="col" class="py-3 px-4">Observación</th>
                    </tr>
                </thead>
                <tbody id="attendanceTableBody" class="divide-y divide-border-subtle">
                    <tr>
                        <td colspan="4" class="py-6 text-center text-xs text-text-muted">
                            Selecciona una asignatura para ver sus sesiones.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
(function () {
    'use strict';

    var CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    var endpointBase = @json(url('/dashboard/estudiante/asistencia/seccion'));

    var statusBadge = {
        green: 'inline-flex px-2.5 py-0.5 rounded border text-xs font-extrabold bg-[#d1fae5] text-[#065f46] border-emerald-200',
        red:   'inline-flex px-2.5 py-0.5 rounded border text-xs font-extrabold bg-[#ffdad6] text-[#93000a] border-red-200',
        amber: 'inline-flex px-2.5 py-0.5 rounded border text-xs font-extrabold bg-unefa-gold/25 text-unefa-navy border-unefa-gold-dark',
        blue:  'inline-flex px-2.5 py-0.5 rounded border text-xs font-extrabold bg-unefa-blue text-white border-blue-300',
        slate: 'inline-flex px-2.5 py-0.5 rounded border text-xs font-extrabold bg-bg-tertiary text-text-muted border-border-primary'
    };

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }

    function setBodyMessage(msg) {
        var body = document.getElementById('attendanceTableBody');
        if (!body) return;
        body.innerHTML = '<tr><td colspan="4" class="py-6 text-center text-xs text-text-muted">' + esc(msg) + '</td></tr>';
    }

    function renderHistory(history) {
        var body = document.getElementById('attendanceTableBody');
        if (!body) return;

        if (!Array.isArray(history) || history.length === 0) {
            setBodyMessage('Sin sesiones registradas para esta asignatura.');
            return;
        }

        body.innerHTML = history.map(function (row) {
            var cls = statusBadge[row.color] || statusBadge.slate;
            return '' +
                '<tr class="hover:bg-bg-secondary">' +
                    '<td class="py-3 px-4 font-mono text-xs text-text-secondary whitespace-nowrap">' + esc(row.date) + '</td>' +
                    '<td class="py-3 px-4 text-text-secondary">' + esc(row.method ?? '—') + '</td>' +
                    '<td class="py-3 px-4 whitespace-nowrap">' +
                        '<span class="' + cls + '">' + esc(row.status) + '</span>' +
                    '</td>' +
                    '<td class="py-3 px-4 text-text-muted text-xs">' + esc(row.status_raw ?? '') + '</td>' +
                '</tr>';
        }).join('');
    }

    function markSelected(btn) {
        document.querySelectorAll('.subject-item').forEach(function (el) {
            var on = el === btn;
            el.setAttribute('aria-selected', on ? 'true' : 'false');
            el.classList.toggle('bg-unefa-gold/10', on);
            el.classList.toggle('border-l-4', on);
            el.classList.toggle('border-l-unefa-gold', on);
            el.classList.toggle('border-l-transparent', !on);
        });
    }

    async function loadSection(btn) {
        var sectionId = btn.getAttribute('data-section-id');
        if (!sectionId) return;

        var codigo   = btn.getAttribute('data-codigo') || '';
        var seccion  = btn.getAttribute('data-seccion') || '';
        var profesor = btn.getAttribute('data-profesor') || '';
        var subheading = document.getElementById('detailSubheading');

        markSelected(btn);

        if (subheading) {
            subheading.textContent = codigo + ' · Sec. ' + seccion + ' · ' + profesor;
        }

        setBodyMessage('Cargando sesiones...');

        try {
            var res = await fetch(endpointBase + '/' + encodeURIComponent(sectionId), {
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });

            if (!res.ok) {
                setBodyMessage('No se pudo cargar el historial de esta asignatura (HTTP ' + res.status + ').');
                return;
            }

            var json = await res.json();
            renderHistory(json.history || []);
        } catch (e) {
            setBodyMessage('Error de conexión al cargar el historial.');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.subject-item').forEach(function (btn) {
            btn.addEventListener('click', function () { loadSection(btn); });
        });
    });
})();
</script>