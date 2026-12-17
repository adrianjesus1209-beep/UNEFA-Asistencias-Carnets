{{-- Asignación de coordinadores de carrera (coordinator.assign) con modal y validación de PIN --}}
@php
    $carreras = [
        ['id' => 1, 'codigo' => 'SYS-ING', 'nombre' => 'Ingeniería de Sistemas', 'coordinator_id' => null, 'coordinador_nombre' => null, 'coordinador_cedula' => null, 'coordinador_correo' => null],
        ['id' => 2, 'codigo' => 'TEL-ING', 'nombre' => 'Ingeniería de Telecomunicaciones', 'coordinator_id' => 14, 'coordinador_nombre' => 'Dr. Marcos Peña Colmenares', 'coordinador_cedula' => 'V-11.234.567', 'coordinador_correo' => 'marcos.pena@unefa.edu.ve'],
        ['id' => 3, 'codigo' => 'MEC-ING', 'nombre' => 'Ingeniería Mecánica', 'coordinator_id' => 21, 'coordinador_nombre' => 'Prof. Elena Carolina Rivas Mendoza', 'coordinador_cedula' => 'V-14.230.890', 'coordinador_correo' => 'elena.rivas@unefa.edu.ve'],
        ['id' => 4, 'codigo' => 'ELE-ING', 'nombre' => 'Ingeniería Electrónica', 'coordinator_id' => null, 'coordinador_nombre' => null, 'coordinador_cedula' => null, 'coordinador_correo' => null],
        ['id' => 5, 'codigo' => 'LIC-ADM', 'nombre' => 'Licenciatura en Administración', 'coordinator_id' => 22, 'coordinador_nombre' => 'Prof. Juan Carlos Blanco Pérez', 'coordinador_cedula' => 'V-12.345.678', 'coordinador_correo' => 'juan.blanco@unefa.edu.ve'],
    ];

    $candidatos = [
        ['user_id' => 14, 'nombre' => 'Dr. Marcos Peña Colmenares', 'cedula' => 'V-11.234.567'],
        ['user_id' => 21, 'nombre' => 'Prof. Elena Carolina Rivas Mendoza', 'cedula' => 'V-14.230.890'],
        ['user_id' => 22, 'nombre' => 'Prof. Juan Carlos Blanco Pérez', 'cedula' => 'V-12.345.678'],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Asignación de Coordinadores de Carrera',
    'descripcion' => 'Designa o actualiza el coordinador académico responsable de cada carrera con confirmación de PIN institucional.',
    'fecha' => 'Dirección Institucional',
])

{{-- Listado de carreras y coordinadores actuales + botón modal --}}
<section aria-labelledby="dirCareersListTitle" class="bg-white rounded-xl border-[1.5px] border-border-primary shadow-panel overflow-hidden">
    <div class="coord-header-bar px-5 py-4 border-b border-border-primary">
        <div class="min-w-0">
            <h2 id="dirCareersListTitle" class="text-base font-extrabold text-unefa-navy">Carreras y Coordinadores Vigentes</h2>
            <p class="text-xs text-text-muted mt-0.5">Toda asignación o remoción solicita tu PIN de autorización.</p>
        </div>
        <div class="coord-header-actions">
            <button
                type="button"
                command="show-modal"
                commandfor="dirAssignCoordDialog"
                class="px-4 py-2 rounded-lg bg-unefa-gold text-unefa-navy border-[1.5px] border-unefa-gold-dark text-xs font-extrabold cursor-pointer hover:bg-unefa-gold-light whitespace-nowrap"
            >
                + Asignar Coordinador
            </button>
        </div>
    </div>

    <div class="coord-table-wrap" tabindex="0" role="region" aria-labelledby="dirCareersListTitle">
        <table class="coord-table text-left text-xs">
            <caption class="sr-only">Listado de carreras y sus coordinadores asignados</caption>
            <thead class="bg-bg-secondary text-text-muted uppercase font-bold">
                <tr>
                    <th scope="col" class="px-4 py-3">Código</th>
                    <th scope="col" class="px-4 py-3">Carrera</th>
                    <th scope="col" class="px-4 py-3">Coordinador actual</th>
                    <th scope="col" class="px-4 py-3">Cédula / Correo</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                    <th scope="col" class="px-4 py-3 text-right">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-primary">
                @foreach($carreras as $carrera)
                    <tr>
                        <th scope="row" class="px-4 py-3 font-mono font-bold text-unefa-blue">{{ $carrera['codigo'] }}</th>
                        <td data-label="Carrera" class="px-4 py-3 font-bold text-unefa-navy">{{ $carrera['nombre'] }}</td>
                        <td data-label="Coordinador" class="px-4 py-3">
                            @if($carrera['coordinator_id'])
                                <span class="font-semibold text-unefa-navy">{{ $carrera['coordinador_nombre'] }}</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full bg-[#ffdad6] text-[#93000a] font-extrabold">Sin asignar</span>
                            @endif
                        </td>
                        <td data-label="Contacto" class="px-4 py-3 text-text-secondary">
                            @if($carrera['coordinator_id'])
                                <div>
                                    <span class="block font-mono">{{ $carrera['coordinador_cedula'] }}</span>
                                    <span class="block text-[0.7rem] text-text-muted">{{ $carrera['coordinador_correo'] }}</span>
                                </div>
                            @else
                                <span class="text-text-muted">—</span>
                            @endif
                        </td>
                        <td data-label="Estado" class="px-4 py-3">
                            @if($carrera['coordinator_id'])
                                <span class="px-2.5 py-1 rounded-full bg-[#d1fae5] text-[#065f46] font-extrabold">Activo</span>
                            @else
                                <span class="text-text-muted">Pendiente</span>
                            @endif
                        </td>
                        <td data-label="Acción" class="coord-cell-actions px-4 py-3 text-right">
                            @if($carrera['coordinator_id'])
                                <button
                                    type="button"
                                    data-open-dir-remove
                                    data-career-id="{{ $carrera['id'] }}"
                                    data-coord-id="{{ $carrera['coordinator_id'] }}"
                                    data-career-name="{{ $carrera['nombre'] }}"
                                    data-coord-name="{{ $carrera['coordinador_nombre'] }}"
                                    class="min-h-[2.5rem] px-3 py-1.5 rounded-lg bg-[#ffdad6] text-[#93000a] font-bold cursor-pointer hover:bg-unefa-red hover:text-white"
                                >
                                    Remover
                                </button>
                            @else
                                <button
                                    type="button"
                                    data-open-dir-assign
                                    data-career-id="{{ $carrera['id'] }}"
                                    class="min-h-[2.5rem] px-3 py-1.5 rounded-lg bg-unefa-navy text-white font-bold cursor-pointer hover:bg-unefa-navy-soft"
                                >
                                    Asignar
                                </button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.dashboard.table-pagination', ['perPage' => 4, 'ariaLabel' => 'Paginación de carreras y coordinadores'])
</section>

{{-- Modal: Asignar coordinador a carrera --}}
<dialog
    id="dirAssignCoordDialog"
    closedby="any"
    aria-labelledby="dirAssignFormTitle"
    class="m-auto w-[min(92vw,34rem)] rounded-xl border-2 border-unefa-navy bg-white p-6 text-text-primary shadow-2xl"
>
    <div class="flex items-start justify-between gap-4 pb-3 border-b border-border-primary">
        <div>
            <h2 id="dirAssignFormTitle" class="text-lg font-black text-unefa-navy">Designar Coordinador de Carrera</h2>
            <p class="text-xs text-text-muted mt-0.5">Confirma la carrera, el usuario candidato y tu PIN de autorización.</p>
        </div>
        <button type="button" data-close-dialog="dirAssignCoordDialog" aria-label="Cerrar ventana" class="text-xl font-bold text-text-muted hover:text-unefa-navy bg-transparent border-0 cursor-pointer">×</button>
    </div>

    {{-- TODO(backend): verificar security_pin contra user_account.security_pin_hash (y pin_expires_at), actualizar career.coordinator_id y activar role_id = 3 en user_role --}}
    <form method="POST" action="{{ route('director.coordinadores.asignar') }}" class="mt-4 flex flex-col gap-4 text-xs">
        @csrf
        <div>
            <label for="dirCareerId" class="block font-bold text-text-secondary mb-1">Carrera</label>
            <select id="dirCareerId" name="career_id" required class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
                @foreach($carreras as $carrera)
                    <option value="{{ $carrera['id'] }}">{{ $carrera['codigo'] }} — {{ $carrera['nombre'] }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="dirCoordinatorId" class="block font-bold text-text-secondary mb-1">Coordinador designado</label>
            <select id="dirCoordinatorId" name="coordinator_id" required class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
                @foreach($candidatos as $candidato)
                    <option value="{{ $candidato['user_id'] }}">{{ $candidato['nombre'] }} ({{ $candidato['cedula'] }})</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="dirSecurityPin" class="block font-bold text-text-secondary mb-1">PIN de autorización</label>
            <input
                id="dirSecurityPin"
                name="security_pin"
                type="password"
                inputmode="numeric"
                minlength="4"
                maxlength="8"
                required
                autocomplete="one-time-code"
                placeholder="Ingresa tu PIN institucional"
                class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white"
            >
        </div>

        <div class="coord-form-actions pt-2 border-t border-border-primary">
            <button type="button" data-close-dialog="dirAssignCoordDialog" class="min-h-[2.75rem] px-4 py-2 rounded-lg bg-white border border-border-primary text-unefa-navy font-bold cursor-pointer hover:bg-bg-secondary">
                Cancelar
            </button>
            <button type="submit" class="min-h-[2.75rem] px-5 py-2 rounded-lg bg-unefa-navy text-white font-extrabold cursor-pointer hover:bg-unefa-navy-soft">
                Autorizar y Asignar
            </button>
        </div>
    </form>
</dialog>

{{-- Modal: Remover coordinador con validación de PIN --}}
<dialog
    id="dirRemoveCoordDialog"
    closedby="any"
    aria-labelledby="dirRemoveTitle"
    class="m-auto w-[min(92vw,28rem)] rounded-xl border-2 border-unefa-red bg-white p-6 text-text-primary shadow-2xl"
>
    <div class="flex items-start justify-between gap-4 pb-3 border-b border-border-primary">
        <div>
            <h2 id="dirRemoveTitle" class="text-lg font-black text-unefa-navy">Remover Coordinador</h2>
            <p id="removeCareerLabel" class="text-xs font-bold text-unefa-blue mt-0.5"></p>
        </div>
        <button type="button" data-close-dialog="dirRemoveCoordDialog" aria-label="Cerrar ventana" class="text-xl font-bold text-text-muted hover:text-unefa-navy bg-transparent border-0 cursor-pointer">×</button>
    </div>

    {{-- TODO(backend): validar security_pin_hash, fijar career.coordinator_id = NULL y desactivar user_role (role_id = 3) --}}
    <form method="POST" action="{{ route('director.coordinadores.remover') }}" class="mt-4 flex flex-col gap-4 text-xs">
        @csrf
        <input type="hidden" id="removeCareerId" name="career_id" value="">
        <input type="hidden" id="removeCoordId" name="coordinator_id" value="">
        <div>
            <label for="removeSecurityPin" class="block font-bold text-text-secondary mb-1">Confirmar con PIN de autorización</label>
            <input
                id="removeSecurityPin"
                name="security_pin"
                type="password"
                inputmode="numeric"
                minlength="4"
                maxlength="8"
                required
                autocomplete="one-time-code"
                placeholder="Ingresa tu PIN institucional"
                class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white"
            >
        </div>

        <div class="coord-form-actions pt-2 border-t border-border-primary">
            <button type="button" data-close-dialog="dirRemoveCoordDialog" class="min-h-[2.75rem] px-4 py-2 rounded-lg bg-white border border-border-primary text-unefa-navy font-bold cursor-pointer hover:bg-bg-secondary">
                Cancelar
            </button>
            <button type="submit" class="min-h-[2.75rem] px-5 py-2 rounded-lg bg-unefa-red text-white font-extrabold cursor-pointer hover:opacity-95">
                Confirmar Remoción
            </button>
        </div>
    </form>
</dialog>
