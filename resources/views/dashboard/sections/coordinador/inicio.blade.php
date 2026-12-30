{{-- Panel principal de Coordinación — datos reales del backend --}}
@php
    $banner = $bannerData ?? [];
    $stats  = $metrics ?? [];
    $totalSections = (int) ($stats['sections'] ?? 0);
    $totalTeachers = (int) ($stats['teachers'] ?? 0);
    $pendingCount  = (int) ($stats['pending_count'] ?? 0);
    $totalStudents = (int) ($stats['students'] ?? 0);
    $attendanceRate = $stats['attendance_rate'] ?? '0.0%';
    $careersList = $careers ?? collect();
    $activeCareer = $career ?? null;
    $activeCareerId = $activeCareer->id ?? null;
    $hasMultipleCareers = $careersList->count() > 1;
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Panel de Coordinación Académica',
    'descripcion' => 'Métricas globales de la carrera y acceso directo a la gestión académica.',
    'fecha' => 'Periodo Académico ' . ($activePeriod->period_name ?? '—'),
])

{{-- ═══════════════════════════════════════════════════════════
     SELECTOR DE CARRERA (solo si el coordinador tiene > 1)
     ═══════════════════════════════════════════════════════════ --}}
@if($hasMultipleCareers)
    <section aria-label="Selector de carrera" class="mt-4 bg-white border-[1.5px] border-border-primary rounded-xl shadow-panel p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-[0.6px] text-unefa-blue">
                    CARRERA SELECCIONADA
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

            <form method="GET" action="{{ route('dashboard.coordinador') }}" class="flex flex-wrap items-center gap-2">
                <label for="careerSelector" class="text-xs font-extrabold text-unefa-navy whitespace-nowrap">
                    Cambiar carrera:
                </label>
                <select
                    id="careerSelector"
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

        {{-- Chips de acceso rápido a cada carrera --}}
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($careersList as $c)
                @php
                    $isActive = (int) $c->id === (int) $activeCareerId;
                @endphp
                <a
                    href="{{ route('dashboard.coordinador', ['career_id' => (int) $c->id]) }}"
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

{{-- Métricas globales reales (de la carrera seleccionada) --}}
<section aria-label="Resumen académico" class="coord-kpi-grid-4 mt-5">
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Docentes Adscritos',
        'valor' => (string) $totalTeachers,
        'subtitulo' => 'Con cátedra asignada',
        'borde' => 'border-t-unefa-blue',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Secciones Activas',
        'valor' => (string) $totalSections,
        'subtitulo' => 'Periodo ' . ($activePeriod->period_name ?? '—'),
        'borde' => 'border-t-unefa-gold',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Asistencia Global',
        'valor' => (string) $attendanceRate,
        'subtitulo' => 'Cumplimiento de la carrera',
        'borde' => 'border-t-unefa-green',
        'tamanoValor' => 'text-2xl',
        'valorClase' => 'text-unefa-green',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Estudiantes Activos',
        'valor' => (string) $totalStudents,
        'subtitulo' => 'Matrícula vigente',
        'borde' => 'border-t-unefa-navy',
        'tamanoValor' => 'text-2xl',
    ])
</section>