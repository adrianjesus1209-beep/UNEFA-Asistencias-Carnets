@php
    $rol = $rol ?? 'profesor';
@endphp
{{-- Seccion Carga Horaria y Secciones Asignadas — 100% datos reales del backend --}}
@php
    $cards          = $sectionCards ?? collect();
    $periodName     = $period->period_name ?? '';
    $totalInscritos = 0;
    foreach ($cards as $c) {
        $totalInscritos += (int) ($c['estudiantes'] ?? 0);
    }
@endphp

<div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl sm:text-[1.75rem] font-black tracking-tight text-unefa-navy">Carga Horaria y Secciones Asignadas</h1>
        <div class="flex flex-wrap items-center gap-2 mt-2">
            <span class="px-2.5 py-0.5 rounded bg-unefa-blue text-white text-xs font-extrabold">Periodo {{ $periodName }}</span>
            <span class="px-2.5 py-0.5 rounded bg-bg-tertiary text-unefa-navy border border-border-primary text-xs font-bold">{{ $cards->count() }} Secciones</span>
            <span class="px-2.5 py-0.5 rounded bg-unefa-gold/25 text-unefa-navy border border-unefa-gold-dark text-xs font-extrabold">{{ $totalInscritos }} Estudiantes Totales</span>
        </div>
    </div>
</div>

{{-- Detalle de Secciones Asignadas --}}
<section aria-labelledby="secTableTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
    <div class="px-5 py-4 border-b border-border-primary">
        <h2 id="secTableTitle" class="text-base font-extrabold text-unefa-navy">Resumen de Secciones y Avance de Clases</h2>
        <p class="text-xs text-text-muted mt-0.5">Datos en vivo desde el servicio de docente.</p>
    </div>
    <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="secTableTitle">
        <table class="w-full text-left border-collapse text-sm">
            <caption class="sr-only">Resumen de secciones, avance de sesiones cerradas y promedio de asistencia</caption>
            <thead>
                <tr class="bg-bg-secondary border-b border-border-primary text-[0.72rem] font-extrabold uppercase tracking-wider text-text-muted">
                    <th scope="col" class="py-3 px-4">Sección</th>
                    <th scope="col" class="py-3 px-4">Asignatura</th>
                    <th scope="col" class="py-3 px-4">Aula</th>
                    <th scope="col" class="py-3 px-4">Horario</th>
                    <th scope="col" class="py-3 px-4 text-center">Inscritos</th>
                    <th scope="col" class="py-3 px-4 text-center">Sesiones</th>
                    <th scope="col" class="py-3 px-4 text-center">% Asistencia</th>
                    <th scope="col" class="py-3 px-4 text-right">Gestión</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle">
                @forelse($cards as $card)
                    <tr class="hover:bg-bg-secondary">
                        <th scope="row" class="py-3.5 px-4 font-mono text-xs font-extrabold text-unefa-blue">{{ $card['seccion'] }}</th>
                        <td class="py-3.5 px-4 font-bold text-unefa-navy">
                            {{ $card['materia'] }}
                            <span class="block text-xs font-mono text-text-muted">{{ $card['codigo'] }}</span>
                        </td>
                        <td class="py-3.5 px-4 text-xs text-text-secondary">{{ $card['aula'] }}</td>
                        <td class="py-3.5 px-4 text-xs text-text-secondary">{{ $card['horario'] }}</td>
                        <td class="py-3.5 px-4 text-center font-bold">{{ $card['estudiantes'] }}</td>
                        <td class="py-3.5 px-4 text-center font-mono" data-sessions-count="{{ $card['id'] }}">—</td>
                        <td class="py-3.5 px-4 text-center font-black text-[#047857]">{{ $card['asistencia'] }}</td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <a href="{{ route('dashboard.profesor.seccion', ['seccion' => 'actas']) }}" class="px-3 py-1.5 rounded bg-unefa-gold text-unefa-navy font-extrabold text-xs mr-1.5 no-underline">Acta</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-8 px-4 text-center text-sm text-text-muted">
                            No tiene secciones activas en el período {{ $periodName }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<script>
(function () {
    var endpoint = @json(url('/dashboard/profesor/cursos'));
    fetch(endpoint, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (json) {
            if (!json || !Array.isArray(json.courses)) return;
            json.courses.forEach(function (c) {
                var cell = document.querySelector('[data-sessions-count="' + c.id + '"]');
                if (cell) cell.textContent = c.sessions_count ?? 0;
            });
        })
        .catch(function () {});
})();
</script>