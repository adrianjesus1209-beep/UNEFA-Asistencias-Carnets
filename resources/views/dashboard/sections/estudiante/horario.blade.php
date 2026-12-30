{{-- Seccion Horario y Materias --}}
@php
    $materias = $asignaturas ?? [];
@endphp

<div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl sm:text-[1.75rem] font-black tracking-tight text-unefa-navy">Horario Semanal y Materias Inscritas</h1>
        <div class="flex flex-wrap items-center gap-2 mt-2">
            <span class="px-2.5 py-0.5 rounded bg-unefa-blue text-white text-xs font-extrabold">{{ $periodo['nombre'] ?? 'Período' }}</span>
            <span class="px-2.5 py-0.5 rounded bg-bg-tertiary text-unefa-navy border border-border-primary text-xs font-bold">{{ $estudiante['semestre_ordinal'] ?? '' }} · {{ $estudiante['carrera'] ?? '' }}</span>
            <span class="px-2.5 py-0.5 rounded bg-unefa-gold/25 text-unefa-navy border border-unefa-gold-dark text-xs font-extrabold">{{ count($materias) }} Asignaturas</span>
        </div>
    </div>
</div>

<section aria-labelledby="weeklyGridTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
    <div class="px-5 py-4 border-b border-border-primary flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="weeklyGridTitle" class="text-base font-extrabold text-unefa-navy">Horario de Clases Semanal</h2>
            <p class="text-xs text-text-muted mt-0.5">Cada asignatura con su día y bloque horario registrado.</p>
        </div>
    </div>

    <div tabindex="0" role="region" aria-labelledby="weeklyGridTitle" class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <caption class="sr-only">Horario semanal de asignaturas inscritas</caption>
            <thead>
                <tr class="bg-bg-secondary border-b border-border-primary text-[0.72rem] font-extrabold uppercase tracking-wider text-text-muted">
                    <th scope="col" class="py-3 px-4">Código</th>
                    <th scope="col" class="py-3 px-4">Asignatura</th>
                    <th scope="col" class="py-3 px-4">Sección</th>
                    <th scope="col" class="py-3 px-4">Día</th>
                    <th scope="col" class="py-3 px-4">Horario</th>
                    <th scope="col" class="py-3 px-4">Aula</th>
                    <th scope="col" class="py-3 px-4">Docente</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle">
                @forelse($materias as $m)
                    <tr class="hover:bg-bg-secondary">
                        <td class="py-3 px-4 font-mono text-xs font-bold text-unefa-blue">{{ $m['codigo'] }}</td>
                        <th scope="row" class="py-3 px-4 font-bold text-unefa-navy">{{ $m['nombre'] }}</th>
                        <td class="py-3 px-4 text-text-secondary">{{ $m['seccion'] }}</td>
                        <td class="py-3 px-4 text-text-secondary">{{ $m['day_of_week'] }}</td>
                        <td class="py-3 px-4 font-mono text-xs">{{ $m['start_time'] }} - {{ $m['end_time'] }}</td>
                        <td class="py-3 px-4 text-text-secondary">{{ $m['aula'] }}</td>
                        <td class="py-3 px-4 text-text-secondary">{{ $m['profesor'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-6 text-center text-sm text-text-muted">No hay asignaturas inscritas en el período actual.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>