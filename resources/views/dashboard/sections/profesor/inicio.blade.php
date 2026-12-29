@php
    $rol = $rol ?? 'profesor';
@endphp
{{-- Seccion Inicio del Panel Docente — 100% datos reales del backend --}}
@php
    $cards      = $sectionCards ?? collect();
    $periodName = $period->period_name ?? '';
    $banner     = $bannerData ?? [
        'nombre'       => 'Docente UNEFA',
        'cedula'       => 'V-00000000',
        'departamento' => 'Dpto. Académico',
        'subtitulo'    => '',
        'matricula'    => '',
    ];
@endphp

<div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl sm:text-[1.75rem] font-black tracking-tight text-unefa-navy">Panel Principal del Docente</h1>
        <p class="text-sm text-text-muted mt-1">Control de sesiones de clase activas, carga horaria del día y seguimiento de asistencia.</p>
    </div>
    <div class="flex flex-wrap items-center gap-3">
        <span class="text-xs font-bold text-unefa-blue bg-white border border-border-primary px-3 py-2 rounded-lg">
            {{ now()->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}
        </span>
    </div>
</div>

{{-- Banda de Identidad Docente + KPIs reales --}}
<section aria-label="Resumen operativo del docente" class="bg-white border-[1.5px] border-border-primary rounded-xl p-5 sm:p-6 shadow-panel grid grid-cols-1 xl:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] gap-6 items-center">
    <div>
        <span class="inline-flex items-center px-2.5 py-0.5 rounded bg-bg-tertiary text-unefa-blue font-extrabold text-[0.72rem] uppercase tracking-wider mb-2">
            Personal Docente · Dedicación Exclusiva
        </span>
        <h2 class="text-xl font-extrabold text-unefa-navy">{{ $banner['nombre'] }}</h2>
        <p class="text-sm font-semibold text-text-muted mt-1">
            {{ $banner['departamento'] }}{{ $banner['subtitulo'] !== '' ? ' · ' . $banner['subtitulo'] : '' }}
        </p>
        <p class="text-xs font-mono text-text-muted mt-1">{{ $banner['cedula'] }} · {{ $banner['matricula'] }}</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @include('partials.dashboard.kpi-card', [
            'compacta' => true,
            'titulo' => 'Secciones Asignadas',
            'valor' => (string) ($totalSections ?? 0),
            'subtitulo' => 'Periodo Activo ' . $periodName,
            'borde' => 'border-t-unefa-blue',
            'tamanoValor' => 'text-2xl',
        ])
        @include('partials.dashboard.kpi-card', [
            'compacta' => true,
            'titulo' => 'Estudiantes Inscritos',
            'valor' => (string) ($totalStudents ?? 0),
            'subtitulo' => ($globalRate ?? '0.0%') . ' asistencia promedio',
            'borde' => 'border-t-unefa-green',
            'tamanoValor' => 'text-2xl',
            'subtituloClase' => 'font-bold text-[#047857]',
        ])
        @include('partials.dashboard.kpi-card', [
            'compacta' => true,
            'titulo' => 'Clases Impartidas',
            'valor' => (string) ($totalSessions ?? 0),
            'subtitulo' => 'Sesiones registradas en el período',
            'borde' => 'border-t-unefa-gold',
            'tamanoValor' => 'text-2xl',
        ])
    </div>
</section>

{{-- Tabla de Secciones Asignadas (datos reales) --}}
<section aria-labelledby="docenteClasesTitle" class="bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel overflow-hidden">
    <div class="px-5 py-4 border-b border-border-primary flex items-center justify-between gap-4">
        <div>
            <h2 id="docenteClasesTitle" class="text-base font-extrabold text-unefa-navy">Secciones Asignadas — Periodo {{ $periodName }}</h2>
            <p class="text-xs text-text-muted mt-0.5">Acceso directo a apertura de sesión, asistencia y actas oficiales PDF.</p>
        </div>
        <a href="{{ route('dashboard.profesor.seccion', ['seccion' => 'carga']) }}" class="text-xs font-bold text-unefa-blue hover:underline">Ver horario semanal →</a>
    </div>

    <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="docenteClasesTitle">
        <table class="w-full text-left border-collapse text-sm">
            <caption class="sr-only">Secciones académicas asignadas al docente en el período activo</caption>
            <thead>
                <tr class="bg-bg-secondary border-b border-border-primary text-[0.72rem] font-extrabold uppercase tracking-wider text-text-muted">
                    <th scope="col" class="py-3 px-4">Sección</th>
                    <th scope="col" class="py-3 px-4">Asignatura</th>
                    <th scope="col" class="py-3 px-4">Horario / Aula</th>
                    <th scope="col" class="py-3 px-4 text-center">Inscritos</th>
                    <th scope="col" class="py-3 px-4 text-center">Asistencia</th>
                    <th scope="col" class="py-3 px-4 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle">
                @forelse($cards as $card)
                    <tr class="hover:bg-bg-secondary">
                        <th scope="row" class="py-3.5 px-4 font-mono text-xs font-extrabold text-unefa-blue whitespace-nowrap">{{ $card['seccion'] }}</th>
                        <td class="py-3.5 px-4">
                            <span class="block font-bold text-unefa-navy">{{ $card['materia'] }}</span>
                            <span class="text-xs font-mono text-text-muted">{{ $card['codigo'] }}</span>
                        </td>
                        <td class="py-3.5 px-4 text-xs text-text-secondary whitespace-nowrap">
                            {{ $card['horario'] }} · {{ $card['aula'] }}
                        </td>
                        <td class="py-3.5 px-4 text-center font-bold text-unefa-navy">{{ $card['estudiantes'] }}</td>
                        <td class="py-3.5 px-4 text-center font-bold text-unefa-navy">{{ $card['asistencia'] }}</td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <a href="{{ route('dashboard.profesor.seccion', ['seccion' => 'actas']) }}" class="inline-flex items-center px-3 py-1.5 rounded bg-unefa-navy-soft text-white text-xs font-bold hover:bg-unefa-blue no-underline mr-1.5">Ver acta</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 px-4 text-center text-sm text-text-muted">
                            No tiene secciones activas en el período {{ $periodName }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>