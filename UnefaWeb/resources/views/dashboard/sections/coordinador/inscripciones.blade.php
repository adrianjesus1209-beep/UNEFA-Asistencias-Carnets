{{-- Validación de inscripciones por sección y control de materias arrastradas (section_enrollment) --}}
@php
    $inscripciones = [
        ['id' => 101, 'estudiante' => 'Carlos Eduardo González', 'cedula' => 'V-28.450.129', 'seccion' => '01S-2610-D1', 'materia' => 'Ingeniería de Software II', 'is_dragged' => false, 'validated_by_coordinator' => false, 'estado' => 'Pendiente', 'clase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
        ['id' => 102, 'estudiante' => 'Luis Fernando Mendoza', 'cedula' => 'V-29.874.310', 'seccion' => '01S-2610-N1', 'materia' => 'Bases de Datos I', 'is_dragged' => true, 'validated_by_coordinator' => false, 'estado' => 'Pendiente', 'clase' => 'bg-[#ffdad6] text-[#93000a]'],
        ['id' => 103, 'estudiante' => 'Ana Gabriela Torres', 'cedula' => 'V-30.120.441', 'seccion' => '02S-2612-D1', 'materia' => 'Arquitectura de Software', 'is_dragged' => false, 'validated_by_coordinator' => true, 'estado' => 'Validado', 'clase' => 'bg-[#d1fae5] text-[#065f46]'],
        ['id' => 104, 'estudiante' => 'Diego Andrés Castillo', 'cedula' => 'V-28.732.190', 'seccion' => '02S-2612-N1', 'materia' => 'Redes y Teleproceso', 'is_dragged' => false, 'validated_by_coordinator' => false, 'estado' => 'Pendiente', 'clase' => 'bg-unefa-gold/20 text-unefa-gold-dark'],
        ['id' => 105, 'estudiante' => 'María Alejandra Ruiz', 'cedula' => 'V-29.114.602', 'seccion' => '01S-2610-D1', 'materia' => 'Sistemas Operativos', 'is_dragged' => false, 'validated_by_coordinator' => true, 'estado' => 'Validado', 'clase' => 'bg-[#d1fae5] text-[#065f46]'],
        ['id' => 106, 'estudiante' => 'Jesús Gabriel Paredes', 'cedula' => 'V-28.991.204', 'seccion' => '03S-2614-D1', 'materia' => 'Base de Datos II', 'is_dragged' => true, 'validated_by_coordinator' => false, 'estado' => 'Pendiente', 'clase' => 'bg-[#ffdad6] text-[#93000a]'],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Validación de Inscripciones y Arrastres',
    'descripcion' => 'Supervisión de matrícula por sección y control de avance por materias arrastradas.',
    'fecha' => 'Periodo Académico 2026-II',
])

<section aria-label="Resumen de matrícula" class="coord-kpi-grid-3">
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

<section aria-labelledby="coordEnrollmentsTitle" class="bg-white rounded-xl border-[1.5px] border-border-primary shadow-panel overflow-hidden">
    <div class="px-5 py-4 border-b border-border-primary">
        <h2 id="coordEnrollmentsTitle" class="text-base font-extrabold text-unefa-navy">Listado de Inscripciones en Carrera</h2>
        <p class="text-xs text-text-muted mt-0.5">Valida la carga académica inscrita y verifica prelaciones o materias de arrastre.</p>
    </div>

    <div class="coord-table-wrap" tabindex="0" role="region" aria-labelledby="coordEnrollmentsTitle">
        <table class="coord-table text-left text-xs">
            <caption class="sr-only">Listado de inscripciones pendientes y validadas</caption>
            <thead class="bg-bg-secondary text-text-muted uppercase font-bold">
                <tr>
                    <th scope="col" class="px-4 py-3">Estudiante</th>
                    <th scope="col" class="px-4 py-3">Cédula</th>
                    <th scope="col" class="px-4 py-3">Sección</th>
                    <th scope="col" class="px-4 py-3">Asignatura</th>
                    <th scope="col" class="px-4 py-3">Arrastre</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                    <th scope="col" class="px-4 py-3 text-right">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-primary">
                @foreach ($inscripciones as $row)
                    <tr>
                        <th scope="row" class="px-4 py-3 font-bold text-unefa-navy">{{ $row['estudiante'] }}</th>
                        <td data-label="Cédula" class="px-4 py-3 font-mono text-text-secondary">{{ $row['cedula'] }}</td>
                        <td data-label="Sección" class="px-4 py-3 font-mono font-bold">{{ $row['seccion'] }}</td>
                        <td data-label="Asignatura" class="px-4 py-3">{{ $row['materia'] }}</td>
                        <td data-label="Arrastre" class="px-4 py-3 font-semibold">{{ $row['is_dragged'] ? 'Sí (Arrastre)' : 'No' }}</td>
                        <td data-label="Estado" class="px-4 py-3">
                            <span class="px-2.5 py-1 rounded-full font-extrabold {{ $row['clase'] }}">{{ $row['estado'] }}</span>
                        </td>
                        <td data-label="Acción" class="coord-cell-actions px-4 py-3 text-right">
                            @if(!$row['validated_by_coordinator'])
                                {{-- TODO(backend): conectar con controlador para actualizar section_enrollment.validated_by_coordinator y status --}}
                                <form method="POST" action="{{ route('coordinador.inscripciones.validar') }}" class="coord-action-form inline-flex items-center justify-end gap-1.5">
                                    @csrf
                                    <input type="hidden" name="enrollment_id" value="{{ $row['id'] }}">
                                    <button type="submit" name="decision" value="approve" class="min-h-[2.5rem] px-3 py-1.5 rounded-lg bg-unefa-navy text-white font-bold cursor-pointer hover:bg-unefa-navy-soft">
                                        Validar
                                    </button>
                                    <button type="submit" name="decision" value="reject" class="min-h-[2.5rem] px-3 py-1.5 rounded-lg bg-[#ffdad6] text-[#93000a] font-bold cursor-pointer hover:bg-unefa-red hover:text-white">
                                        Rechazar
                                    </button>
                                </form>
                            @else
                                <span class="font-mono text-[0.7rem] text-[#047857] font-bold">Validada</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.dashboard.table-pagination', ['perPage' => 4, 'ariaLabel' => 'Paginación de inscripciones'])
</section>
