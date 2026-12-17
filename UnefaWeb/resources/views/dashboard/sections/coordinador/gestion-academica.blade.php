{{-- Gestión académica: períodos (academic_period), secciones (section) y docente (teacher_subject) --}}
@php
    $periodos = [
        ['id' => 1, 'period_name' => '2026-II', 'start_date' => '2026-09-14', 'end_date' => '2027-01-16', 'duration_weeks' => 16, 'status' => 'Active', 'status_label' => 'Activo'],
        ['id' => 2, 'period_name' => '2027-I', 'start_date' => '2027-02-08', 'end_date' => '2027-06-05', 'duration_weeks' => 16, 'status' => 'Planned', 'status_label' => 'Planificado'],
    ];

    $secciones = [
        ['section_name' => '01S-2610-D1', 'subject' => 'Ingeniería de Software II', 'teacher' => 'Prof. Elena Rivas', 'classroom' => 'Aula 04', 'day_of_week' => 'Lunes', 'start_time' => '08:00', 'end_time' => '10:00', 'tolerance_minutes' => 15, 'status' => 'Activa'],
        ['section_name' => '01S-2610-N1', 'subject' => 'Bases de Datos II', 'teacher' => 'Prof. Juan Blanco', 'classroom' => 'Lab. Sistemas 2', 'day_of_week' => 'Martes', 'start_time' => '17:30', 'end_time' => '19:30', 'tolerance_minutes' => 15, 'status' => 'Activa'],
        ['section_name' => '02S-2612-D1', 'subject' => 'Arquitectura de Software', 'teacher' => 'Prof. Ana Morales', 'classroom' => 'Lab. Comp. 1', 'day_of_week' => 'Miércoles', 'start_time' => '10:30', 'end_time' => '12:30', 'tolerance_minutes' => 15, 'status' => 'Activa'],
        ['section_name' => '02S-2612-N1', 'subject' => 'Redes y Teleproceso', 'teacher' => 'Prof. Manuel Silva', 'classroom' => 'Aula B-108', 'day_of_week' => 'Jueves', 'start_time' => '18:00', 'end_time' => '20:00', 'tolerance_minutes' => 10, 'status' => 'Activa'],
        ['section_name' => '03S-2614-D1', 'subject' => 'Sistemas Operativos', 'teacher' => 'Prof. Luis Vásquez', 'classroom' => 'Lab. Linux 1', 'day_of_week' => 'Viernes', 'start_time' => '10:00', 'end_time' => '12:00', 'tolerance_minutes' => 15, 'status' => 'Activa'],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Gestión Académica y Horarios',
    'descripcion' => 'Administración de períodos académicos, secciones horarias, aulas, tolerancia y asignación de docentes.',
    'fecha' => 'Periodo Académico 2026-II',
])

{{-- Secciones ofertadas y períodos académicos en pestañas --}}
<section data-tabs aria-label="Gestión de secciones y períodos académicos" class="bg-white rounded-xl border-[1.5px] border-border-primary shadow-panel overflow-hidden">
    <div role="tablist" aria-label="Vistas de gestión académica" class="unefa-tablist unefa-tablist-2">
        <button
            type="button"
            id="coordOfferingsTab"
            role="tab"
            aria-selected="true"
            aria-controls="coordOfferingsPanel"
            tabindex="0"
            class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
        >
            Secciones Ofertadas
        </button>
        <button
            type="button"
            id="coordPeriodsTab"
            role="tab"
            aria-selected="false"
            aria-controls="coordPeriodsPanel"
            tabindex="-1"
            class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
        >
            Períodos Académicos
        </button>
    </div>

    {{-- Panel 1: Secciones ofertadas --}}
    <div id="coordOfferingsPanel" role="tabpanel" aria-labelledby="coordOfferingsTab">
        <div class="coord-header-bar px-5 py-4 border-b border-border-primary">
            <div class="min-w-0">
                <h2 id="coordOfferingsTitle" class="text-base font-extrabold text-unefa-navy">Secciones Ofertadas en el Período</h2>
                <p class="text-xs text-text-muted mt-0.5">Consulta la programación semanal, aula, docente titular y tolerancia configurada.</p>
            </div>
            <div class="coord-header-actions">
                <button
                    type="button"
                    command="show-modal"
                    commandfor="coordNewSectionDialog"
                    class="px-4 py-2 rounded-lg bg-unefa-gold text-unefa-navy border-[1.5px] border-unefa-gold-dark text-xs font-extrabold cursor-pointer hover:bg-unefa-gold-light whitespace-nowrap"
                >
                    + Nueva Sección
                </button>
            </div>
        </div>

        <div class="coord-table-wrap" tabindex="0" role="region" aria-labelledby="coordOfferingsTitle">
            <table class="coord-table text-left text-xs">
                <caption class="sr-only">Secciones ofertadas en el período académico</caption>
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
                            <td data-label="Asignatura" class="px-4 py-3">{{ $sec['subject'] }}</td>
                            <td data-label="Docente" class="px-4 py-3">{{ $sec['teacher'] }}</td>
                            <td data-label="Aula" class="px-4 py-3">{{ $sec['classroom'] }}</td>
                            <td data-label="Horario" class="px-4 py-3">{{ $sec['day_of_week'] }} · {{ $sec['start_time'] }} - {{ $sec['end_time'] }}</td>
                            <td data-label="Tolerancia" class="px-4 py-3 font-semibold">{{ $sec['tolerance_minutes'] }} min</td>
                            <td data-label="Estado" class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-[#d1fae5] text-[#065f46] font-bold">{{ $sec['status'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.dashboard.table-pagination', ['perPage' => 4, 'ariaLabel' => 'Paginación de secciones ofertadas'])
    </div>

    {{-- Panel 2: Control de períodos académicos --}}
    <div id="coordPeriodsPanel" role="tabpanel" aria-labelledby="coordPeriodsTab" hidden class="hidden">
        <div class="p-5 grid grid-cols-1 gap-4">
            <div>
                <h2 id="coordPeriodTitle" class="text-base font-extrabold text-unefa-navy">Períodos Académicos</h2>
                <p class="text-xs text-text-muted mt-0.5">Actualiza la vigencia y disponibilidad de cada período académico.</p>
            </div>

            <div class="coord-two-col">
                @foreach($periodos as $periodo)
                    <article class="coord-panel rounded-xl border border-border-primary bg-bg-secondary p-4 gap-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-text-muted uppercase">{{ $periodo['duration_weeks'] }} semanas · {{ $periodo['start_date'] }} al {{ $periodo['end_date'] }}</p>
                                <h3 class="text-lg font-black text-unefa-navy mt-1">{{ $periodo['period_name'] }}</h3>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-extrabold shrink-0 {{ $periodo['status'] === 'Active' ? 'bg-[#d1fae5] text-[#065f46]' : 'bg-bg-tertiary text-text-muted' }}">
                                {{ $periodo['status_label'] }}
                            </span>
                        </div>

                        {{-- TODO(backend): conectar a controlador para actualizar academic_period.status --}}
                        <form method="POST" action="{{ route('coordinador.periodos.estado') }}" class="coord-period-form">
                            @csrf
                            <input type="hidden" name="period_id" value="{{ $periodo['id'] }}">
                            <select name="status" aria-label="Estado del periodo {{ $periodo['period_name'] }}" class="h-11 w-full rounded-lg border border-border-primary px-3 text-xs bg-white font-semibold">
                                <option value="Active" @selected($periodo['status'] === 'Active')>Activo</option>
                                <option value="Planned" @selected($periodo['status'] === 'Planned')>Planificado</option>
                                <option value="Closed" @selected($periodo['status'] === 'Closed')>Cerrado</option>
                            </select>
                            <button type="submit" class="min-h-[2.75rem] px-4 py-2 rounded-lg bg-unefa-navy text-white text-xs font-extrabold cursor-pointer hover:bg-unefa-navy-soft whitespace-nowrap">
                                Actualizar estado
                            </button>
                        </form>
                    </article>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- Modal: Apertura de Sección y Asignación Docente --}}
<dialog
    id="coordNewSectionDialog"
    closedby="any"
    aria-labelledby="coordSectionFormTitle"
    class="m-auto w-[min(94vw,36rem)] rounded-xl border-2 border-unefa-navy bg-white p-6 text-text-primary shadow-2xl"
>
    <div class="flex items-start justify-between gap-4 pb-3 border-b border-border-primary">
        <div>
            <h2 id="coordSectionFormTitle" class="text-lg font-black text-unefa-navy">Apertura de Sección y Asignación Docente</h2>
            <p class="text-xs text-text-muted mt-0.5">Registra una nueva sección asignando asignatura, docente, aula, bloque horario y tolerancia.</p>
        </div>
        <button type="button" data-close-dialog="coordNewSectionDialog" aria-label="Cerrar ventana" class="text-xl font-bold text-text-muted hover:text-unefa-navy bg-transparent border-0 cursor-pointer">×</button>
    </div>

    {{-- TODO(backend): validar disponibilidad horaria y persistir en section y teacher_subject --}}
    <form method="POST" action="{{ route('coordinador.secciones.store') }}" class="mt-4 unefa-modal-grid text-xs">
        @csrf
        <div>
            <label for="secPeriodId" class="block font-bold text-text-secondary mb-1">Período Académico</label>
            <select id="secPeriodId" name="period_id" required class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
                @foreach($periodos as $periodo)
                    <option value="{{ $periodo['id'] }}">{{ $periodo['period_name'] }} ({{ $periodo['status_label'] }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="secSubjectId" class="block font-bold text-text-secondary mb-1">Asignatura</label>
            <select id="secSubjectId" name="subject_id" required class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
                <option value="1">Ingeniería de Software II</option>
                <option value="2">Bases de Datos II</option>
                <option value="3">Arquitectura de Software</option>
            </select>
        </div>
        <div>
            <label for="secTeacherId" class="block font-bold text-text-secondary mb-1">Docente Titular</label>
            <select id="secTeacherId" name="teacher_id" required class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
                <option value="1">Prof. Elena Rivas</option>
                <option value="2">Prof. Juan Blanco</option>
                <option value="3">Prof. Ana Morales</option>
            </select>
        </div>
        <div>
            <label for="secName" class="block font-bold text-text-secondary mb-1">Código de Sección</label>
            <input id="secName" name="section_name" type="text" required placeholder="Ej: 01S-2610-D1" class="h-11 w-full rounded-lg border border-border-primary px-3">
        </div>
        <div>
            <label for="secClassroom" class="block font-bold text-text-secondary mb-1">Aula / Laboratorio</label>
            <input id="secClassroom" name="classroom" type="text" required placeholder="Ej: Aula 04" class="h-11 w-full rounded-lg border border-border-primary px-3">
        </div>
        <div>
            <label for="secDay" class="block font-bold text-text-secondary mb-1">Día de la Semana</label>
            <select id="secDay" name="day_of_week" required class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
                <option value="Monday">Lunes</option>
                <option value="Tuesday">Martes</option>
                <option value="Wednesday">Miércoles</option>
                <option value="Thursday">Jueves</option>
                <option value="Friday">Viernes</option>
                <option value="Saturday">Sábado</option>
            </select>
        </div>
        <div>
            <label for="secStartTime" class="block font-bold text-text-secondary mb-1">Hora de Inicio</label>
            <input id="secStartTime" name="start_time" type="time" value="08:00" required class="h-11 w-full rounded-lg border border-border-primary px-3">
        </div>
        <div>
            <label for="secEndTime" class="block font-bold text-text-secondary mb-1">Hora de Fin</label>
            <input id="secEndTime" name="end_time" type="time" value="10:00" required class="h-11 w-full rounded-lg border border-border-primary px-3">
        </div>
        <div>
            <label for="secTolerance" class="block font-bold text-text-secondary mb-1">Tolerancia (min)</label>
            <input id="secTolerance" name="tolerance_minutes" type="number" min="0" max="60" value="15" required class="h-11 w-full rounded-lg border border-border-primary px-3">
        </div>

        <div class="coord-form-actions pt-2 border-t border-border-primary">
            <button type="button" data-close-dialog="coordNewSectionDialog" class="min-h-[2.75rem] px-4 py-2 rounded-lg bg-white border border-border-primary text-unefa-navy font-bold cursor-pointer hover:bg-bg-secondary">
                Cancelar
            </button>
            <button type="submit" class="min-h-[2.75rem] px-5 py-2 rounded-lg bg-unefa-navy text-white font-extrabold cursor-pointer hover:bg-unefa-navy-soft">
                Guardar Sección
            </button>
        </div>
    </form>
</dialog>
