{{-- Panel principal de Dirección Institucional — solo KPIs globales --}}
@php
    $rol = $rol ?? 'director';

    $director         = $director ?? [];
    $periodo          = $periodo ?? ['id' => null, 'nombre' => '', 'is_active' => false, 'secciones_activas' => 0, 'tiene_actividad' => false];
    $metricas         = $metricas ?? [];
    $catalogoCarreras = $catalogo_carreras ?? [];

    $totalEstudiantes     = (int) ($metricas['matricula_total'] ?? $metricas['estudiantes_registrados'] ?? 0);
    $totalPersonal        = (int) ($metricas['personal_activo'] ?? 0);
    $totalCarreras        = (int) ($metricas['carreras_activas'] ?? count($catalogoCarreras));
    $asistenciaGeneral    = (string) ($metricas['asistencia_general'] ?? '0.0%');
    $lecturasQr           = (int) ($metricas['lecturas_qr'] ?? 0);
    $coordinadoresActivos = (int) ($metricas['coordinadores_activos'] ?? 0);
    $profesoresActivos    = (int) ($metricas['profesores_activos'] ?? 0);

    $carrerasSinCoordinador = 0;
    foreach ($catalogoCarreras as $c) {
        $coord = (string) ($c['coordinador'] ?? '');
        if ($coord === '' || $coord === 'Sin coordinador asignado' || $coord === 'Sin asignar') {
            $carrerasSinCoordinador++;
        }
    }

    $seccionesActivas = (int) ($periodo['secciones_activas'] ?? 0);
    $periodoNombre    = (string) ($periodo['nombre'] ?? '') ?: 'Sin período activo';
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Panel de Dirección Institucional',
    'descripcion' => 'Indicadores institucionales globales del período actual.',
    'fecha' => 'Período ' . $periodoNombre,
])

<section aria-label="Indicadores globales institucionales" class="coord-kpi-grid-4">
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Estudiantes Activos',
        'valor' => number_format($totalEstudiantes),
        'subtitulo' => 'Matrícula regular vigente',
        'borde' => 'border-t-unefa-blue',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Personal Activo',
        'valor' => number_format($totalPersonal),
        'subtitulo' => $profesoresActivos . ' docentes · ' . $coordinadoresActivos . ' coordinadores',
        'borde' => 'border-t-unefa-gold',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Carreras Registradas',
        'valor' => number_format($totalCarreras),
        'subtitulo' => $carrerasSinCoordinador > 0
            ? $carrerasSinCoordinador . ' sin coordinador asignado'
            : 'Todas con coordinador',
        'borde' => 'border-t-unefa-red',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Asistencia del Período',
        'valor' => $asistenciaGeneral,
        'subtitulo' => $lecturasQr . ' lecturas QR · ' . $seccionesActivas . ' secciones activas',
        'borde' => 'border-t-unefa-green',
        'tamanoValor' => 'text-2xl',
        'valorClase' => 'text-unefa-green',
    ])
</section>