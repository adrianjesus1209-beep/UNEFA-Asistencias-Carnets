{{-- Validación de inscripciones por sección y control de materias arrastradas --}}
@php
    $inscripciones = [
        ['estudiante' => 'Carlos Eduardo González', 'cedula' => 'V-28.450.129', 'seccion' => '01S-2610-D1', 'materia' => 'Ingeniería de Software II', 'arrastre' => 'No', 'estado' => 'Pendiente', 'clase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
        ['estudiante' => 'Luis Fernando Mendoza', 'cedula' => 'V-29.874.310', 'seccion' => '01S-2610-N1', 'materia' => 'Bases de Datos I', 'arrastre' => 'Sí (Bloqueado)', 'estado' => 'Pendiente', 'clase' => 'bg-unefa-red/10 text-unefa-red'],
        ['estudiante' => 'Ana Gabriela Torres', 'cedula' => 'V-30.120.441', 'seccion' => '02S-2612-D1', 'materia' => 'Arquitectura de Software', 'arrastre' => 'No', 'estado' => 'Inscrito', 'clase' => 'bg-unefa-green/10 text-[#047857]'],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Validación de Inscripciones y Arrastres',
    'descripcion' => 'Supervisión de matrícula por sección y bloqueo de avance por materias arrastradas.',
    'fecha' => 'Periodo Académico 2026-II',
])

<section class="grid grid-cols-1 md:grid-cols-3 gap-4">
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Inscripciones Activas',
        'valor' => '342',
        'subtitulo' => 'Periodo 2026-II',
        'borde' => 'border-t-unefa-blue',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Por Validar',
        'valor' => '19',
        'subtitulo' => 'Pendientes de confirmación',
        'borde' => 'border-t-unefa-gold',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Con Arrastre',
        'valor' => '12',
        'subtitulo' => 'Avance de semestre bloqueado',
        'borde' => 'border-t-unefa-red',
        'tamanoValor' => 'text-2xl',
    ])
</section>

<section class="bg-white rounded-2xl border border-border-primary shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-border-primary">
        <h2 class="text-sm font-black text-unefa-navy">Listado de Inscripciones en Carrera</h2>
        <p class="text-xs text-text-muted">Valida la carga académica y verifica las prelaciones y materias arrastradas.</p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead class="bg-bg-secondary text-text-muted uppercase font-bold">
                <tr>
                    <th class="px-4 py-3">Estudiante</th>
                    <th class="px-4 py-3">Cédula</th>
                    <th class="px-4 py-3">Sección</th>
                    <th class="px-4 py-3">Asignatura</th>
                    <th class="px-4 py-3">Arrastre</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-primary">
                @foreach ($inscripciones as $row)
                    <tr>
                        <td class="px-4 py-3 font-bold text-unefa-navy">{{ $row['estudiante'] }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $row['cedula'] }}</td>
                        <td class="px-4 py-3 font-bold">{{ $row['seccion'] }}</td>
                        <td class="px-4 py-3">{{ $row['materia'] }}</td>
                        <td class="px-4 py-3 font-semibold">{{ $row['arrastre'] }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-1 rounded-full font-extrabold {{ $row['clase'] }}">{{ $row['estado'] }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" class="px-3 py-1.5 rounded-lg bg-unefa-navy text-white font-bold">Validar</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>