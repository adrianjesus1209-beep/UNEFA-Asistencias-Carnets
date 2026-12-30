@php
    $rol = $rol ?? 'profesor';
@endphp
{{-- Seccion Actas de Asistencia Institucionales  — 100% datos reales --}}
<div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl sm:text-[1.75rem] font-black tracking-tight text-unefa-navy">Actas de Asistencia Institucionales </h1>
        <p class="text-sm text-text-muted mt-1">Consulta de acumulados por sección.</p>
    </div>
</div>

{{-- Selector de Sección (se llena por JS con datos reales) --}}
<section aria-label="Seleccionar sección para acta" class="grid grid-cols-1 md:grid-cols-3 gap-4" id="actSectionCards">
    <div class="col-span-full rounded-xl border border-dashed border-border-primary bg-bg-secondary p-6 text-center text-sm text-text-muted">
        Cargando secciones…
    </div>
</section>

{{-- Indicadores de la Sección Seleccionada --}}
<section aria-label="Métricas de la sección seleccionada" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Promedio Asistencia',
        'valor' => '—',
        'valorId' => 'actKpiAvg',
        'tamanoValor' => 'text-2xl',
        'borde' => 'border-t-unefa-green',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Sesiones',
        'valor' => '—',
        'valorId' => 'actKpiSessions',
        'tamanoValor' => 'text-2xl',
        'borde' => 'border-t-unefa-blue',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Total Inscritos',
        'valor' => '—',
        'valorId' => 'actKpiEnrolled',
        'tamanoValor' => 'text-2xl',
        'borde' => 'border-t-unefa-gold',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'En Riesgo (<75%)',
        'valor' => '—',
        'valorId' => 'actKpiRisk',
        'tamanoValor' => 'text-2xl',
        'valorClase' => 'text-unefa-red',
        'borde' => 'border-t-unefa-red',
    ])
</section>

{{-- Tabla Consolidada del Acta --}}
<section aria-labelledby="actTableTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
    <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="actTableTitle" class="text-base font-extrabold text-unefa-navy">Consolidado de Asistencia</h2>
            <p id="actTableSubtitle" class="text-xs text-text-muted mt-0.5">Seleccione una sección para ver el consolidado.</p>
        </div>
    </div>
    <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="actTableTitle">
        <table class="w-full text-left border-collapse text-sm">
            <caption class="sr-only">Consolidado de asistencias acumuladas por estudiante para emisión de acta</caption>
            <thead>
                <tr class="bg-bg-secondary border-b border-border-primary text-[0.72rem] font-extrabold uppercase tracking-wider text-text-muted">
                    <th scope="col" class="py-3 px-4">Cédula</th>
                    <th scope="col" class="py-3 px-4">Estudiante</th>
                    <th scope="col" class="py-3 px-4 text-center">Presentes</th>
                    <th scope="col" class="py-3 px-4 text-center">Ausentes</th>
                    <th scope="col" class="py-3 px-4 text-right">% Acumulado</th>
                </tr>
            </thead>
            <tbody id="actRosterBody" class="divide-y divide-border-subtle">
                <tr>
                    <td colspan="5" class="py-8 px-4 text-center text-sm text-text-muted">
                        Cargando consolidado…
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<script>
(function () {
    'use strict';

    var endpoint = @json(url('/dashboard/profesor/cursos'));

    var state = {
        courses: [],
        activeId: null,
        selected: null,
    };

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }

    function setActive(id) {
        state.activeId = id;
        state.selected = state.courses.find(function (c) { return c.id === id; }) || null;
        renderCards();
        renderKpis();
        renderRoster();
    }

    function renderCards() {
        var root = document.getElementById('actSectionCards');
        if (!root) return;
        root.innerHTML = '';

        if (!state.courses.length) {
            root.innerHTML = '<div class="col-span-full rounded-xl border border-dashed border-border-primary bg-bg-secondary p-6 text-center text-sm text-text-muted">No hay secciones activas en el período.</div>';
            return;
        }

        state.courses.forEach(function (c) {
            var on = c.id === state.activeId;
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = on
                ? 'text-left rounded-xl bg-white border-2 border-unefa-navy shadow-panel overflow-hidden cursor-pointer'
                : 'text-left rounded-xl bg-white border-[1.5px] border-border-primary hover:bg-bg-secondary overflow-hidden cursor-pointer';
            btn.innerHTML =
                '<span class="block h-1 w-full ' + (on ? 'bg-unefa-gold' : 'bg-transparent') + '"></span>' +
                '<div class="p-4">' +
                    '<div class="flex items-center justify-between">' +
                        '<span class="font-mono text-xs font-extrabold text-unefa-blue">' + esc(c.section) + '</span>' +
                        '<span class="text-xs font-black ' + (c.sessions_count === 0 ? 'text-text-muted' : 'text-[#047857]') + '">' +
                            Number(c.attendance_rate || 0).toFixed(1).replace('.', ',') + '%' +
                        '</span>' +
                    '</div>' +
                    '<p class="font-extrabold text-sm text-unefa-navy mt-1">' + esc(c.name) + '</p>' +
                    '<p class="text-xs text-text-muted mt-0.5">' + esc(c.room) + ' · ' + (c.sessions_count || 0) + ' sesiones</p>' +
                '</div>';
            btn.addEventListener('click', function () { setActive(c.id); });
            root.appendChild(btn);
        });
    }

    function renderKpis() {
        var elAvg = document.getElementById('actKpiAvg');
        var elSes = document.getElementById('actKpiSessions');
        var elEnr = document.getElementById('actKpiEnrolled');
        var elRsk = document.getElementById('actKpiRisk');
        var zeroEl = document.getElementById('zeroSessionsNotice');
        var tblTitle = document.getElementById('actTableTitle');
        var tblSub = document.getElementById('actTableSubtitle');

        var c = state.selected;
        if (!c) {
            if (elAvg) elAvg.textContent = '—';
            if (elSes) elSes.textContent = '—';
            if (elEnr) elEnr.textContent = '—';
            if (elRsk) elRsk.textContent = '—';
            if (zeroEl) zeroEl.classList.add('hidden');
            if (tblTitle) tblTitle.textContent = 'Consolidado de Asistencia';
            if (tblSub) tblSub.textContent = 'Seleccione una sección para ver el consolidado.';
            return;
        }

        var riskCount = (c.students || []).filter(function (s) {
            return (s.total_sessions || 0) > 0 && ((s.present_count + s.late_count + s.excused_count) / s.total_sessions) < 0.75;
        }).length;

        if (elAvg) elAvg.textContent = Number(c.attendance_rate || 0).toFixed(1).replace('.', ',') + '%';
        if (elSes) elSes.textContent = String(c.sessions_count || 0);
        if (elEnr) elEnr.textContent = String(c.students_count || 0);
        if (elRsk) elRsk.textContent = String(riskCount);
        if (zeroEl) zeroEl.classList.toggle('hidden', (c.sessions_count || 0) > 0);
        if (tblTitle) tblTitle.textContent = 'Consolidado de Asistencia — ' + c.section;
        if (tblSub) tblSub.textContent = c.subject_code + ' · ' + c.name + ' · ' + (c.room || '');
    }

    function renderRoster() {
        var body = document.getElementById('actRosterBody');
        if (!body) return;
        body.innerHTML = '';

        var c = state.selected;
        if (!c || !Array.isArray(c.students) || c.students.length === 0) {
            body.innerHTML = '<tr><td colspan="5" class="py-8 px-4 text-center text-sm text-text-muted">Sin estudiantes inscritos en esta sección.</td></tr>';
            return;
        }

        c.students.forEach(function (s) {
            var total = s.total_sessions || 0;
            var attended = (s.present_count || 0) + (s.late_count || 0) + (s.excused_count || 0);
            var pct = total > 0 ? Math.round((attended / total) * 100) : 0;
            var risk = total > 0 && pct < 75;

            var tr = document.createElement('tr');
            tr.className = 'hover:bg-bg-secondary';
            tr.innerHTML =
                '<th scope="row" class="py-3.5 px-4 font-mono text-xs font-bold text-unefa-navy whitespace-nowrap text-left">' + esc(s.cedula) + '</th>' +
                '<td class="py-3.5 px-4 font-bold text-unefa-navy">' + esc(s.name) + '</td>' +
                '<td class="py-3.5 px-4 text-center font-mono">' + (s.present_count || 0) + '</td>' +
                '<td class="py-3.5 px-4 text-center font-mono">' + (s.absent_count || 0) + '</td>' +
                '<td class="py-3.5 px-4 text-right whitespace-nowrap">' +
                    '<span class="' + (total === 0
                        ? 'px-2.5 py-0.5 rounded bg-bg-tertiary text-text-muted font-mono font-bold text-xs'
                        : risk
                            ? 'px-2.5 py-0.5 rounded bg-[#ffdad6] text-[#93000a] font-mono font-extrabold text-xs'
                            : 'px-2.5 py-0.5 rounded bg-[#d1fae5] text-[#065f46] font-mono font-extrabold text-xs'
                    ) + '">' + pct + '%' + (risk ? ' · Riesgo' : '') + '</span>' +
                '</td>';
            body.appendChild(tr);
        });
    }

    
    document.addEventListener('DOMContentLoaded', function () {
        fetch(endpoint, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (json) {
                if (!json || !Array.isArray(json.courses)) return;
                state.courses = json.courses;
                if (state.courses.length > 0) {
                    setActive(state.courses[0].id);
                } else {
                    renderCards();
                    renderKpis();
                    renderRoster();
                }
            })
            .catch(function () {
                renderCards();
                renderKpis();
                renderRoster();
            });

        var btn = document.getElementById('btnEmitActPdf');
        if (btn) btn.addEventListener('click', openPdfModal);
    });
})();
</script>