{{-- Gestión Académica: sesiones ofertadas, asistencia docente y docentes adscritos --}}
@php
    $careersList = $careers ?? collect();
    $activeCareer = $career ?? null;
    $activeCareerId = $activeCareer->id ?? null;
    $hasMultipleCareers = $careersList->count() > 1;
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Gestión Académica',
    'descripcion' => 'Sesiones ofertadas, asistencia docente y docentes adscritos de la carrera seleccionada.',
    'fecha' => 'Periodo ' . ($activePeriod->period_name ?? '—'),
])

{{-- ═══════════════════════════════════════════════════════════
     SELECTOR DE CARRERA (solo si el coordinador tiene > 1)
     ═══════════════════════════════════════════════════════════ --}}
@if($hasMultipleCareers)
    <section aria-label="Selector de carrera" class="mb-5 bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-[0.6px] text-unefa-blue">
                    CARRERA EN GESTIÓN
                </p>
                <p class="text-base font-black text-unefa-navy truncate">
                    {{ $activeCareer->career_name ?? 'Sin carrera' }}
                </p>
                @if(!empty($activeCareer->career_code))
                    <p class="text-[11px] font-mono font-bold text-text-muted">
                        Código: {{ $activeCareer->career_code }}
                    </p>
                @endif
            </div>

            <form method="GET" action="{{ route('dashboard.coordinador.seccion', ['seccion' => 'gestion-academica']) }}" class="flex flex-wrap items-center gap-2">
                <label for="careerSelectorGA" class="text-xs font-extrabold text-unefa-navy whitespace-nowrap">
                    Cambiar carrera:
                </label>
                <select
                    id="careerSelectorGA"
                    name="career_id"
                    class="h-10 min-w-[220px] rounded-lg border-[1.5px] border-border-primary bg-white px-3 text-xs font-bold text-unefa-navy focus:border-unefa-blue focus:outline-none"
                    onchange="this.form.submit()"
                >
                    @foreach($careersList as $c)
                        <option value="{{ (int) $c->id }}" @selected((int) $c->id === (int) $activeCareerId)>
                            {{ $c->career_name ?? 'Carrera' }}
                            @if(!empty($c->career_code)) ({{ $c->career_code }})@endif
                        </option>
                    @endforeach
                </select>
                <noscript>
                    <button type="submit" class="h-10 px-3 rounded-lg bg-unefa-navy text-white text-xs font-extrabold">
                        Cambiar
                    </button>
                </noscript>
            </form>
        </div>

        {{-- Chips de acceso rápido --}}
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($careersList as $c)
                @php
                    $isActive = (int) $c->id === (int) $activeCareerId;
                    $href = route('dashboard.coordinador.seccion', ['seccion' => 'gestion-academica', 'career_id' => (int) $c->id]);
                @endphp
                <a
                    href="{{ $href }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-extrabold no-underline transition
                        {{ $isActive
                            ? 'bg-unefa-navy text-white'
                            : 'bg-bg-secondary text-unefa-navy border border-border-primary hover:bg-bg-tertiary' }}"
                >
                    @if(!empty($c->career_code))
                        <span class="font-mono">{{ $c->career_code }}</span>
                    @endif
                    <span>{{ $c->career_name ?? 'Carrera' }}</span>
                    @if($isActive)
                        <span class="w-2 h-2 rounded-full bg-unefa-gold"></span>
                    @endif
                </a>
            @endforeach
        </div>
    </section>
@endif

{{-- ═══════════════════════════════════════════════════════════
     PESTAÑAS: Sesiones Ofertadas / Asistencia docente / Docentes adscritos
     ═══════════════════════════════════════════════════════════ --}}
<section data-tabs aria-label="Supervisión académica de carrera" class="coord-panel bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
    <div role="tablist" aria-label="Vistas de supervisión académica" class="unefa-tablist unefa-tablist-3">
        <button
            type="button"
            id="coordOfferingsTab"
            role="tab"
            aria-selected="true"
            aria-controls="coordOfferingsPanel"
            tabindex="0"
            class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
        >
            Sesiones Ofertadas
        </button>
        <button
            type="button"
            id="coordAttendanceTab"
            role="tab"
            aria-selected="false"
            aria-controls="coordAttendancePanel"
            tabindex="-1"
            class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
        >
            Asistencia docente
        </button>
        <button
            type="button"
            id="coordTeachersTab"
            role="tab"
            aria-selected="false"
            aria-controls="coordTeachersPanel"
            tabindex="-1"
            class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
        >
            Docentes adscritos
        </button>
    </div>

    {{-- Panel 1: Sesiones ofertadas --}}
    <div id="coordOfferingsPanel" role="tabpanel" aria-labelledby="coordOfferingsTab">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 id="coordOfferingsTitle" class="text-base font-extrabold text-unefa-navy">Sesiones Ofertadas en el Período</h2>
                <p class="text-xs text-text-muted mt-0.5">Secciones activas con su docente, aula, horario y sesiones cerradas.</p>
            </div>
            @if($activeCareer)
                <span class="px-2.5 py-1 rounded-full bg-unefa-blue/10 text-unefa-blue text-[11px] font-extrabold">
                    {{ $activeCareer->career_code ?? 'Carrera' }} · {{ $activeCareer->career_name ?? '' }}
                </span>
            @endif
        </div>
        <div class="coord-panel-body coord-table-wrap" tabindex="0" role="region" aria-labelledby="coordOfferingsTitle">
            <table class="coord-table text-left text-xs">
                <caption class="sr-only">Sesiones ofertadas en el período académico</caption>
                <thead>
                    <tr class="bg-bg-secondary border-b border-border-primary text-[0.7rem] font-extrabold uppercase tracking-wider text-text-muted">
                        <th scope="col" class="py-3 px-4">Sección</th>
                        <th scope="col" class="py-3 px-4">Asignatura</th>
                        <th scope="col" class="py-3 px-4">Docente</th>
                        <th scope="col" class="py-3 px-4">Aula</th>
                        <th scope="col" class="py-3 px-4">Día y Horario</th>
                        <th scope="col" class="py-3 px-4">Sesiones</th>
                    </tr>
                </thead>
                <tbody id="coordOfferingsBody" class="divide-y divide-border-subtle">
                    <tr><td colspan="6" class="py-6 px-4 text-center text-xs text-text-muted">Cargando secciones…</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Panel 2: Asistencia de profesores --}}
    <div id="coordAttendancePanel" role="tabpanel" aria-labelledby="coordAttendanceTab" hidden class="hidden">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <h2 id="coordAttendanceTitle" class="text-base font-extrabold text-unefa-navy">Asistencia de profesores</h2>
            <span id="coordAttendanceBadge" class="px-2.5 py-1 rounded-full bg-[#d1fae5] text-[#065f46] text-xs font-extrabold">—</span>
        </div>
        <div class="coord-panel-body coord-table-wrap" tabindex="0" role="region" aria-labelledby="coordAttendanceTitle">
            <table class="coord-table text-left text-xs">
                <caption class="sr-only">Registro de asistencia de profesores a sus sesiones</caption>
                <thead>
                    <tr class="bg-bg-secondary border-b border-border-primary text-[0.7rem] font-extrabold uppercase tracking-wider text-text-muted">
                        <th scope="col" class="py-3 px-4">Profesor</th>
                        <th scope="col" class="py-3 px-4">Registro</th>
                        <th scope="col" class="py-3 px-4">Estado</th>
                    </tr>
                </thead>
                <tbody id="coordAttendanceBody" class="divide-y divide-border-subtle">
                    <tr><td colspan="3" class="py-6 px-4 text-center text-xs text-text-muted">Cargando asistencia…</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Panel 3: Docentes adscritos --}}
    <div id="coordTeachersPanel" role="tabpanel" aria-labelledby="coordTeachersTab" hidden class="hidden">
        <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
            <h2 id="coordTeachersTitle" class="text-base font-extrabold text-unefa-navy">Docentes con cátedra asignada</h2>
        </div>
        <div class="coord-panel-body coord-table-wrap" tabindex="0" role="region" aria-labelledby="coordTeachersTitle">
            <table class="coord-table text-left text-xs">
                <caption class="sr-only">Docentes asignados a asignaturas de la carrera</caption>
                <thead>
                    <tr class="bg-bg-secondary border-b border-border-primary text-[0.7rem] font-extrabold uppercase tracking-wider text-text-muted">
                        <th scope="col" class="py-3 px-4">Docente</th>
                        <th scope="col" class="py-3 px-4">Cédula</th>
                        <th scope="col" class="py-3 px-4">Correo</th>
                        <th scope="col" class="py-3 px-4">Asignaturas</th>
                    </tr>
                </thead>
                <tbody id="coordTeachersBody" class="divide-y divide-border-subtle">
                    <tr><td colspan="4" class="py-6 px-4 text-center text-xs text-text-muted">Cargando docentes…</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<script>
(function () {
    'use strict';

    // ── URLs con career_id si viene seleccionada ──────────────
    var activeCareerId = @json($activeCareerId);
    var careerQuery = activeCareerId ? ('?career_id=' + encodeURIComponent(activeCareerId)) : '';

    var coursesEndpoint    = @json(url('/dashboard/coordinador/courses')) + careerQuery;
    var attendanceEndpoint = @json(url('/dashboard/coordinador/teacher-attendances')) + careerQuery;

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }

    // ── Sesiones Ofertadas ────────────────────────────────────────
    function renderOfferings(sections) {
        var body = document.getElementById('coordOfferingsBody');
        if (!body) return;
        body.innerHTML = '';

        if (!Array.isArray(sections) || sections.length === 0) {
            body.innerHTML = '<tr><td colspan="6" class="py-6 px-4 text-center text-xs text-text-muted">No hay sesiones ofertadas en el período.</td></tr>';
            return;
        }

        sections.forEach(function (c) {
            var slots = c.schedule_slots || c.schedules || [];
            var schedule = slots.map(function (s) {
                return (s.day_of_week || '') + ' · ' + (s.start_time || '') + ' - ' + (s.end_time || '');
            }).join(' / ') || 'Sin horario';

            var teacher = (c.teacher_name || '').toString().trim() || 'Sin asignar';
            var classroom = (c.classroom || '').toString().trim() || 'Por asignar';
            var closedSessions = (c.closed_sessions != null ? c.closed_sessions : (c.sessions_count || 0));
            var sessionsLabel = closedSessions + (closedSessions === 1 ? ' sesión' : ' sesiones');

            var tr = document.createElement('tr');
            tr.innerHTML =
                '<th scope="row" class="py-3 px-4 font-mono font-bold text-unefa-blue whitespace-nowrap">' + esc(c.name) + '</th>' +
                '<td class="py-3 px-4">' +
                    '<span class="block font-semibold text-unefa-navy">' + esc(c.subject_name || '—') + '</span>' +
                    (c.subject_code ? '<span class="block text-[0.68rem] font-mono text-text-muted mt-0.5">' + esc(c.subject_code) + '</span>' : '') +
                '</td>' +
                '<td class="py-3 px-4 text-text-secondary">' + esc(teacher) + '</td>' +
                '<td class="py-3 px-4 text-text-secondary">' + esc(classroom) + '</td>' +
                '<td class="py-3 px-4 text-text-secondary whitespace-nowrap">' + esc(schedule) + '</td>' +
                '<td class="py-3 px-4"><span class="px-2 py-1 rounded text-[0.68rem] font-extrabold bg-[#d1fae5] text-[#065f46]">' + esc(sessionsLabel) + '</span></td>';
            body.appendChild(tr);
        });
    }

    // ── Docentes adscritos ────────────────────────────────────────
    function renderTeachers(teachers) {
        var body = document.getElementById('coordTeachersBody');
        if (!body) return;
        body.innerHTML = '';

        if (!Array.isArray(teachers) || teachers.length === 0) {
            body.innerHTML = '<tr><td colspan="4" class="py-6 px-4 text-center text-xs text-text-muted">No hay docentes adscritos.</td></tr>';
            return;
        }

        teachers.forEach(function (t) {
            var subjects = (t.assigned_sections || []).map(function (s) { return s.subject_name; }).filter(Boolean);
            var uniqueSubjects = subjects.filter(function (v, i, a) { return a.indexOf(v) === i; }).join(', ');

            var fullName = (t.full_name || t.name || '').toString().trim();
            var cedula   = (t.id_number || t.cedula || '').toString().trim();
            var displayName;
            if (fullName !== '') {
                displayName = fullName;
            } else if (cedula !== '') {
                displayName = 'C.I. ' + cedula;
            } else {
                displayName = 'Docente #' + (t.id || '');
            }

            var tr = document.createElement('tr');
            tr.innerHTML =
                '<th scope="row" class="py-3 px-4 font-bold text-unefa-navy">' + esc(displayName) + '</th>' +
                '<td class="py-3 px-4 font-mono">' + esc(cedula || '—') + '</td>' +
                '<td class="py-3 px-4 text-text-secondary">' + esc(t.email || '—') + '</td>' +
                '<td class="py-3 px-4 text-text-secondary">' + esc(uniqueSubjects || 'Sin asignaturas') + '</td>';
            body.appendChild(tr);
        });
    }

    // ── Traducción de estado ──────────────────────────────────────
    function translateAttendanceStatus(status) {
        var raw = (status || '').toString().trim();
        if (raw === '') return { label: '—', cls: 'bg-bg-tertiary text-text-muted' };

        var lower = raw.toLowerCase();
        if (lower === 'present' || lower === 'presente') {
            return { label: 'Presente', cls: 'bg-[#d1fae5] text-[#065f46]' };
        }
        if (lower === 'late' || lower === 'tardanza' || lower === 'tarde') {
            return { label: 'Tardanza', cls: 'bg-unefa-gold/20 text-unefa-gold-dark' };
        }
        if (lower === 'absent' || lower === 'ausente') {
            return { label: 'Ausente', cls: 'bg-[#ffdad6] text-[#93000a]' };
        }
        if (lower === 'excused' || lower === 'justificado' || lower === 'justificada') {
            return { label: 'Justificado', cls: 'bg-unefa-blue/20 text-unefa-blue' };
        }
        return { label: raw, cls: 'bg-bg-tertiary text-text-muted' };
    }

    // ── Asistencia docente ──────────────────────────────────────
    function renderAttendance(attendances) {
        var body = document.getElementById('coordAttendanceBody');
        var badge = document.getElementById('coordAttendanceBadge');
        if (!body) return;
        body.innerHTML = '';

        if (!Array.isArray(attendances) || attendances.length === 0) {
            body.innerHTML = '<tr><td colspan="3" class="py-6 px-4 text-center text-xs text-text-muted">Sin registros de asistencia docente.</td></tr>';
            if (badge) badge.textContent = '0 registros';
            return;
        }

        if (badge) badge.textContent = attendances.length + ' registros';

        attendances.slice(0, 10).forEach(function (a) {
            var firstName = (a.first_name || '').toString().trim();
            var lastName  = (a.last_name  || '').toString().trim();
            var fullName  = (firstName + ' ' + lastName).trim();
            var cedula    = (a.id_number || '').toString().trim();

            var displayName;
            if (fullName !== '') {
                displayName = fullName;
            } else if (cedula !== '') {
                displayName = 'C.I. ' + cedula;
            } else {
                displayName = 'Docente #' + (a.teacher_id || '');
            }

            var showCedulaBelow = fullName !== '' && cedula !== '';

            var statusInfo = translateAttendanceStatus(a.attendance_status);

            var whenRaw = (a.recorded_at || a.attendance_date || '').toString().trim();
            var whenLabel = '—';
            if (whenRaw !== '') {
                try {
                    var iso = whenRaw.replace(' ', 'T');
                    var d = new Date(iso);
                    if (!isNaN(d.getTime())) {
                        whenLabel = d.toLocaleString('es-VE', {
                            year: 'numeric', month: '2-digit', day: '2-digit',
                            hour: '2-digit', minute: '2-digit'
                        });
                    } else {
                        whenLabel = whenRaw;
                    }
                } catch (e) {
                    whenLabel = whenRaw;
                }
            }

            var tr = document.createElement('tr');
            tr.innerHTML =
                '<th scope="row" class="py-3 px-4">' +
                    '<span class="block font-bold text-unefa-navy">' + esc(displayName) + '</span>' +
                    (showCedulaBelow
                        ? '<span class="block mt-0.5 font-mono text-[0.68rem] text-text-muted">' + esc(cedula) + '</span>'
                        : '') +
                '</th>' +
                '<td class="py-3 px-4 text-text-secondary">' + esc(whenLabel) + '</td>' +
                '<td class="py-3 px-4"><span class="px-2 py-1 rounded text-[0.68rem] font-extrabold ' + statusInfo.cls + '">' + esc(statusInfo.label) + '</span></td>';
            body.appendChild(tr);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Pestañas
        document.querySelectorAll('[data-tabs] .tab-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var tabs = btn.closest('[data-tabs]');
                if (!tabs) return;
                tabs.querySelectorAll('.tab-btn').forEach(function (b) {
                    var on = b === btn;
                    b.setAttribute('aria-selected', on ? 'true' : 'false');
                    b.tabIndex = on ? 0 : -1;
                });
                tabs.querySelectorAll('[role="tabpanel"]').forEach(function (p) {
                    p.hidden = p.id !== btn.getAttribute('aria-controls');
                    p.classList.toggle('hidden', p.id !== btn.getAttribute('aria-controls'));
                });
            });
        });

        // Fetch de cursos (con career_id si aplica)
        fetch(coursesEndpoint, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (json) {
                if (!json) return;
                if (Array.isArray(json.sections)) renderOfferings(json.sections);
                if (Array.isArray(json.teachers)) renderTeachers(json.teachers);
            })
            .catch(function () {
                renderOfferings([]);
                renderTeachers([]);
            });

        // Fetch de asistencia docente (con career_id si aplica)
        fetch(attendanceEndpoint, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (json) {
                if (!json) return;
                var list = json.data || json.attendances || json;
                if (Array.isArray(list)) renderAttendance(list);
            })
            .catch(function () {});
    });
})();
</script>