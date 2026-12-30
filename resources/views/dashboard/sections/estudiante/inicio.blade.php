{{-- Seccion Inicio: Panel Principal del Estudiante --}}
@include('partials.dashboard.page-header', [
    'titulo' => 'Panel Principal del Estudiante',
    'descripcion' => 'Resumen académico diario y estado de asistencia.',
    'fecha' => \Illuminate\Support\Carbon::now()->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY'),
])

<section aria-label="Resumen académico del estudiante" class="bg-white border-[1.5px] border-border-primary rounded-xl p-5 sm:p-6 shadow-panel grid grid-cols-1 xl:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] gap-6 items-center">
    <div>
        <span class="inline-flex items-center px-2.5 py-0.5 rounded bg-bg-tertiary text-unefa-blue font-extrabold text-[0.72rem] uppercase tracking-wider mb-2">
            {{ $estudiante['insignia'] ?? 'Estudiante' }} · {{ $estudiante['semestre_ordinal'] ?? '' }}
        </span>
        <h2 class="text-xl font-extrabold text-unefa-navy">{{ $estudiante['nombre'] ?? 'Estudiante' }}</h2>
        <p class="text-sm font-semibold text-text-muted mt-1">
            {{ $estudiante['carrera'] ?? 'Carrera asignada' }} · {{ $estudiante['departamento'] ?? '' }}
        </p>
        <p class="text-xs font-mono text-text-muted mt-1">{{ $estudiante['cedula'] ?? '' }}</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @include('partials.dashboard.kpi-card', [
            'titulo' => 'Asistencia Global',
            'valor' => $metricas['asistencia_global_texto'] ?? '0.0%',
            'subtitulo' => ($metricas['asistencia_global'] ?? 0) >= 75 ? 'Meta cumplida (mín. 75%)' : 'En observación (mín. 75%)',
            'subtituloClase' => ($metricas['asistencia_global'] ?? 0) >= 75 ? 'font-bold text-[#047857]' : 'font-bold text-amber-700',
            'borde' => ($metricas['asistencia_global'] ?? 0) >= 75 ? 'border-t-unefa-green' : 'border-t-unefa-goldDark',
            'tamanoValor' => 'text-2xl',
            'compacta' => true,
        ])
        @include('partials.dashboard.kpi-card', [
            'titulo' => 'Materias Inscritas',
            'valor' => $metricas['materias_inscritas'] ?? '0',
            'subtitulo' => $periodo['nombre'] ?? 'Sin período inscrito',
            'borde' => 'border-t-unefa-blue',
            'tamanoValor' => 'text-2xl',
            'compacta' => true,
        ])
        @include('partials.dashboard.kpi-card', [
            'titulo' => 'Período Actual',
            'valor' => $periodo['nombre'] ?? '—',
            'subtitulo' => 'Período académico activo',
            'borde' => 'border-t-unefa-gold',
            'tamanoValor' => 'text-2xl',
            'compacta' => true,
        ])
    </div>
</section>

<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,8fr)_minmax(0,4fr)] gap-6 items-start">
    <div class="flex min-w-0 flex-col gap-6">
        <section aria-labelledby="asignaturasTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
            <div class="px-5 py-4 border-b border-border-primary flex items-center justify-between gap-4">
                <div>
                    <h2 id="asignaturasTitle" class="text-base font-extrabold text-unefa-navy">Mis Asignaturas Inscritas</h2>
                    <p class="text-xs text-text-muted mt-0.5">Período {{ $periodo['nombre'] ?? '—' }}</p>
                </div>
                <a href="{{ route('dashboard.estudiante.seccion', ['seccion' => 'horario']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Ver horario completo →</a>
            </div>
            <div tabindex="0" role="region" aria-labelledby="asignaturasTitle" class="overflow-x-auto">
                @if(count($asignaturas ?? []) === 0)
                    <div class="p-6 text-center text-sm text-text-muted">No hay asignaturas inscritas en el período actual.</div>
                @else
                    <table class="w-full text-left border-collapse text-sm">
                        <caption class="sr-only">Asignaturas inscritas por el estudiante</caption>
                        <thead>
                            <tr class="bg-bg-secondary border-b border-border-primary text-[0.72rem] font-extrabold uppercase tracking-wider text-text-muted">
                                <th scope="col" class="py-3 px-4">Código</th>
                                <th scope="col" class="py-3 px-4">Asignatura</th>
                                <th scope="col" class="py-3 px-4">Sección</th>
                                <th scope="col" class="py-3 px-4">Aula</th>
                                <th scope="col" class="py-3 px-4">Docente</th>
                                <th scope="col" class="py-3 px-4 text-right">Asistencia</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach($asignaturas as $asig)
                                <tr class="hover:bg-bg-secondary">
                                    <td class="py-3.5 px-4 font-mono text-xs font-bold text-unefa-blue whitespace-nowrap">{{ $asig['codigo'] }}</td>
                                    <th scope="row" class="py-3.5 px-4 font-bold text-unefa-navy">{{ $asig['nombre'] }}</th>
                                    <td class="py-3.5 px-4 text-text-secondary whitespace-nowrap">{{ $asig['seccion'] }}</td>
                                    <td class="py-3.5 px-4 text-text-secondary whitespace-nowrap">{{ $asig['aula'] }}</td>
                                    <td class="py-3.5 px-4 text-text-secondary whitespace-nowrap">{{ $asig['profesor'] }}</td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        @include('partials.dashboard.status-badge', ['texto' => $asig['porcentaje'] . '%', 'variante' => $asig['estado']])
                                        <span class="ml-1.5 text-xs text-text-muted">{{ $asig['asistidas'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </section>
    </div>
</div>