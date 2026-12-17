{{-- Gestión académica: períodos (academic_period), asignaturas, secciones (section) y docente (teacher_subject) --}}
@php
    $periodos = [
        ['id' => 1, 'period_name' => '2026-II', 'start_date' => '2026-09-14', 'end_date' => '2027-01-16', 'duration_weeks' => 16, 'status' => 'Active'],
        ['id' => 2, 'period_name' => '2027-I', 'start_date' => '2027-02-08', 'end_date' => '2027-06-05', 'duration_weeks' => 16, 'status' => 'Planned'],
    ];

    $secciones = [
        [
            'section_name' => '01S-2610-D1',
            'subject' => 'Ingeniería de Software II',
            'teacher' => 'Prof. Elena Rivas',
            'classroom' => 'Aula 04',
            'day_of_week' => 'Lunes',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'tolerance_minutes' => 15,
            'status' => 'Activa',
        ],
        [
            'section_name' => '01S-2610-N1',
            'subject' => 'Bases de Datos II',
            'teacher' => 'Prof. Juan Blanco',
            'classroom' => 'Lab. Sistemas 2',
            'day_of_week' => 'Martes',
            'start_time' => '17:30',
            'end_time' => '19:30',
            'tolerance_minutes' => 15,
            'status' => 'Activa',
        ],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Gestión Académica y Horarios',
    'descripcion' => 'Administración de períodos académicos, secciones horarias, aulas, tolerancia y asignación de docentes.',
    'fecha' => 'Periodo Académico 2026-II',
])

{{-- Control de períodos académicos (academic_period) --}}
<section aria-labelledby="coordPeriodTitle" class="bg-white rounded-2xl border border-border-primary shadow-sm p-5 space-y-4">
    <div>
        <span class="text-[0.68rem] font-extrabold uppercase tracking-wider text-unefa-blue">Tabla academic_period</span>
        <h2 id="coordPeriodTitle" class="text-sm font-black text-unefa-navy mt-0.5">Períodos Académicos</h2>
        <p class="text-xs text-text-muted">Actualiza el estado del período académico (`Active`, `Closed`, `Planned`).</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($periodos as $periodo)
            <article class="rounded-xl border border-border-primary bg-bg-secondary p-4 flex flex-col justify-between gap-3">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold text-text-muted uppercase">{{ $periodo['duration_weeks'] }} semanas · {{ $periodo['start_date'] }} al {{ $periodo['end_date'] }}</p>
                        <h3 class="text-lg font-black text-unefa-navy mt-1">{{ $periodo['period_name'] }}</h3>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-extrabold {{ $periodo['status'] === 'Active' ? 'bg-unefa-green/10 text-[#047857]' : 'bg-bg-tertiary text-text-muted' }}">
                        {{ $periodo['status'] }}
                    </span>
                </div>

                {{-- TODO(backend): conectar a controlador para actualizar academic_period.status --}}
                <form method="POST" action="{{ route('coordinador.periodos.estado') }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="hidden" name="period_id" value="{{ $periodo['id'] }}">
                    <select name="status" aria-label="Estado del periodo {{ $periodo['period_name'] }}" class="rounded-lg border border-border-primary px-3 py-2 text-xs bg-white font-semibold">
                        <option value="Active" @selected($periodo['status'] === 'Active')>Active</option>
                        <option value="Planned" @selected($periodo['status'] === 'Planned')>Planned</option>
                        <option value="Closed" @selected($periodo['status'] === 'Closed')>Closed</option>
                    </select>
                    <button type="submit" class="min-h-[2.5rem] px-3.5 py-2 rounded-lg bg-unefa-navy text-white text-xs font-extrabold cursor-pointer hover:bg-unefa-navy-soft">
                        Actualizar estado
                    </button>
                </form>
            </article>
        @endforeach
    </div>
</section>

{{-- Apertura de sección y asignación docente (section + teacher_subject) --}}
<section aria-labelledby="coordSectionFormTitle" class="bg-white rounded-2xl border border-border-primary shadow-sm p-5 space-y-4">
    <div>
        <span class="text-[0.68rem] font-extrabold uppercase tracking-wider text-unefa-blue">Tablas section y teacher_subject</span>
        <h2 id="coordSectionFormTitle" class="text-sm font-black text-unefa-navy mt-0.5">Apertura de Sección y Asignación Docente</h2>
        <p class="text-xs text-text-muted">Registra una sección horaria validando asignatura, docente, aula, bloque horario y tolerancia.</p>
    </div>

    {{-- TODO(backend): validar disponibilidad horaria y persistir en section y teacher_subject --}}
    <form method="POST" action="{{ route('coordinador.secciones.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
        @csrf
        <div>
            <label for="secPeriodId" class="block font-bold text-text-secondary mb-1">Período Académico</label>
            <select id="secPeriodId" name="period_id" required class="w-full rounded-lg border border-border-primary px-3 py-2 bg-white">
                @foreach($periodos as $periodo)
                    <option value="{{ $periodo['id'] }}">{{ $periodo['period_name'] }} ({{ $periodo['status'] }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="secSubjectId" class="block font-bold text-text-secondary mb-1">Asignatura</label>
            <select id="secSubjectId" name="subject_id" required class="w-full rounded-lg border border-border-primary px-3 py-2 bg-white">
                <option value="1">Ingeniería de Software II</option>
                <option value="2">Bases de Datos II</option>
                <option value="3">Arquitectura de Software</option>
            </select>
        </div>
        <div>
            <label for="secTeacherId" class="block font-bold text-text-secondary mb-1">Docente Titular</label>
            <select id="secTeacherId" name="teacher_id" required class="w-full rounded-lg border border-border-primary px-3 py-2 bg-white">
                <option value="1">Prof. Elena Rivas</option>
                <option value="2">Prof. Juan Blanco</option>
                <option value="3">Prof. Ana Morales</option>
            </select>
        </div>
        <div>
            <label for="secName" class="block font-bold text-text-secondary mb-1">Código de Sección</label>
            <input id="secName" name="section_name" type="text" required placeholder="Ej: 01S-2610-D1" class="w-full rounded-lg border border-border-primary px-3 py-2">
        </div>
        <div>
            <label for="secClassroom" class="block font-bold text-text-secondary mb-1">Aula / Laboratorio</label>
            <input id="secClassroom" name="classroom" type="text" required placeholder="Ej: Aula 04" class="w-full rounded-lg border border-border-primary px-3 py-2">
        </div>
        <div>
            <label for="secDay" class="block font-bold text-text-secondary mb-1">Día de la Semana</label>
            <select id="secDay" name="day_of_week" required class="w-full rounded-lg border border-border-primary px-3 py-2 bg-white">
                <option value="Lunes">Lunes</option>
                <option value="Martes">Martes</option>
                <option value="Miércoles">Miércoles</option>
                <option value="Jueves">Jueves</option>
                <option value="Viernes">Viernes</option>
                <option value="Sábado">Sábado</option>
            </select>
        </div>
        <div>
            <label for="secStartTime" class="block font-bold text-text-secondary mb-1">Hora de Inicio</label>
            <input id="secStartTime" name="start_time" type="time" value="08:00" required class="w-full rounded-lg border border-border-primary px-3 py-2">
        </div>
        <div>
            <label for="secEndTime" class="block font-bold text-text-secondary mb-1">Hora de Fin</label>
            <input id="secEndTime" name="end_time" type="time" value="10:00" required class="w-full rounded-lg border border-border-primary px-3 py-2">
        </div>
        <div>
            <label for="secTolerance" class="block font-bold text-text-secondary mb-1">Tolerancia (min)</label>
            <input id="secTolerance" name="tolerance_minutes" type="number" min="0" max="60" value="15" required class="w-full rounded-lg border border-border-primary px-3 py-2">
        </div>
        <div class="md:col-span-3 flex justify-end pt-1">
            <button type="submit" class="min-h-[2.5rem] px-4 py-2 rounded-lg bg-unefa-navy text-white font-extrabold cursor-pointer hover:bg-unefa-navy-soft">
                Guardar Sección
            </button>
        </div>
    </form>
</section>

<section aria-labelledby="coordOfferingsTitle" class="bg-white rounded-2xl border border-border-primary shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-border-primary">
        <h2 id="coordOfferingsTitle" class="text-sm font-black text-unefa-navy">Secciones Ofertadas en el Período</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead class="bg-bg-secondary text-text-muted uppercase font-bold">
                <tr>
                    <th scope="col" class="px-4 py-3">Sección</th>
                    <th scope="col" class="px-4 py-3">Asignatura</th>
                    <th scope="col" class="px-4 py-3">Docente</th>
                    <th scope="col" class="px-4 py-3">Aula</th>
                    <th scope="col" class="px-4 py-3">Día y Horario</th>
                    <th scope="col" class="px-4 py-3">Tolerancia</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-primary">
                @foreach ($secciones as $sec)
                    <tr>
                        <th scope="row" class="px-4 py-3 font-mono font-bold text-unefa-navy">{{ $sec['section_name'] }}</th>
                        <td class="px-4 py-3">{{ $sec['subject'] }}</td>
                        <td class="px-4 py-3">{{ $sec['teacher'] }}</td>
                        <td class="px-4 py-3">{{ $sec['classroom'] }}</td>
                        <td class="px-4 py-3">{{ $sec['day_of_week'] }} · {{ $sec['start_time'] }} - {{ $sec['end_time'] }}</td>
                        <td class="px-4 py-3 font-semibold">{{ $sec['tolerance_minutes'] }} min</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-unefa-green/10 text-[#047857] font-bold">{{ $sec['status'] }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
