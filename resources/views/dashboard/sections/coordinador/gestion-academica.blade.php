{{-- Gestión académica: períodos, materias, secciones, aulas y horarios --}}
@php
    $secciones = [
        ['codigo' => '01S-2610-D1', 'materia' => 'Ingeniería de Software II', 'docente' => 'Prof. Elena Rivas', 'aula' => 'Aula 04', 'horario' => 'Lun 08:00 - 10:00', 'tolerancia' => '15 min'],
        ['codigo' => '01S-2610-N1', 'materia' => 'Bases de Datos II', 'docente' => 'Prof. Juan Blanco', 'aula' => 'Lab. Sistemas 2', 'horario' => 'Mar 17:30 - 19:30', 'tolerancia' => '15 min'],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Gestión Académica y Horarios',
    'descripcion' => 'Administración de períodos de 16 semanas, asignaturas, secciones, aulas y docentes.',
    'fecha' => 'Periodo Académico 2026-II',
])

<section class="bg-white rounded-2xl border border-border-primary shadow-sm p-5 space-y-4">
    <div>
        <h2 class="text-sm font-black text-unefa-navy">Apertura de Sección y Asignación Docente</h2>
        <p class="text-xs text-text-muted">Registra una sección horaria validando aula, docente y minutos de tolerancia.</p>
    </div>

    <form class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
        <div>
            <label class="block font-bold text-text-secondary mb-1">Asignatura</label>
            <select class="w-full rounded-lg border border-border-primary px-3 py-2 bg-white">
                <option>Ingeniería de Software II</option>
                <option>Bases de Datos II</option>
                <option>Arquitectura de Software</option>
            </select>
        </div>
        <div>
            <label class="block font-bold text-text-secondary mb-1">Docente Titular</label>
            <select class="w-full rounded-lg border border-border-primary px-3 py-2 bg-white">
                <option>Prof. Elena Rivas</option>
                <option>Prof. Juan Blanco</option>
                <option>Prof. Ana Morales</option>
            </select>
        </div>
        <div>
            <label class="block font-bold text-text-secondary mb-1">Código de Sección</label>
            <input type="text" placeholder="Ej: 01S-2610-D1" class="w-full rounded-lg border border-border-primary px-3 py-2">
        </div>
        <div>
            <label class="block font-bold text-text-secondary mb-1">Aula / Laboratorio</label>
            <input type="text" placeholder="Ej: Aula 04" class="w-full rounded-lg border border-border-primary px-3 py-2">
        </div>
        <div>
            <label class="block font-bold text-text-secondary mb-1">Día y Bloque Horario</label>
            <input type="text" placeholder="Ej: Lunes 08:00 - 10:00" class="w-full rounded-lg border border-border-primary px-3 py-2">
        </div>
        <div>
            <label class="block font-bold text-text-secondary mb-1">Tolerancia (min)</label>
            <input type="number" value="15" class="w-full rounded-lg border border-border-primary px-3 py-2">
        </div>
        <div class="md:col-span-3 flex justify-end pt-1">
            <button type="button" class="px-4 py-2 rounded-lg bg-unefa-navy text-white font-extrabold">
                Guardar Sección
            </button>
        </div>
    </form>
</section>

<section class="bg-white rounded-2xl border border-border-primary shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-border-primary">
        <h2 class="text-sm font-black text-unefa-navy">Secciones Ofertadas en el Período</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead class="bg-bg-secondary text-text-muted uppercase font-bold">
                <tr>
                    <th class="px-4 py-3">Sección</th>
                    <th class="px-4 py-3">Asignatura</th>
                    <th class="px-4 py-3">Docente</th>
                    <th class="px-4 py-3">Aula</th>
                    <th class="px-4 py-3">Horario</th>
                    <th class="px-4 py-3">Tolerancia</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-primary">
                @foreach ($secciones as $sec)
                    <tr>
                        <td class="px-4 py-3 font-bold text-unefa-navy">{{ $sec['codigo'] }}</td>
                        <td class="px-4 py-3">{{ $sec['materia'] }}</td>
                        <td class="px-4 py-3">{{ $sec['docente'] }}</td>
                        <td class="px-4 py-3">{{ $sec['aula'] }}</td>
                        <td class="px-4 py-3">{{ $sec['horario'] }}</td>
                        <td class="px-4 py-3 font-semibold">{{ $sec['tolerancia'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>