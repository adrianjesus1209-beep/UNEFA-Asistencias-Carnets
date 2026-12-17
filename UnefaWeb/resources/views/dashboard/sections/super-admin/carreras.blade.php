{{-- Gestión de carreras y asignación de coordinadores mediante modales (career + user_role role_id = 3) --}}
@php
    $carreras = [
        ['id' => 1, 'codigo' => 'SYS-ING', 'nombre' => 'Ingeniería de Sistemas', 'coordinator_id' => null, 'coordinador_nombre' => null, 'coordinador_cedula' => null],
        ['id' => 2, 'codigo' => 'TEL-ING', 'nombre' => 'Ingeniería de Telecomunicaciones', 'coordinator_id' => 14, 'coordinador_nombre' => 'Dr. Marcos Peña Colmenares', 'coordinador_cedula' => 'V-11.234.567'],
        ['id' => 3, 'codigo' => 'MEC-ING', 'nombre' => 'Ingeniería Mecánica', 'coordinator_id' => 21, 'coordinador_nombre' => 'Prof. Elena Carolina Rivas Mendoza', 'coordinador_cedula' => 'V-14.230.890'],
        ['id' => 4, 'codigo' => 'ELE-ING', 'nombre' => 'Ingeniería Electrónica', 'coordinator_id' => null, 'coordinador_nombre' => null, 'coordinador_cedula' => null],
        ['id' => 5, 'codigo' => 'LIC-ADM', 'nombre' => 'Licenciatura en Administración', 'coordinator_id' => 22, 'coordinador_nombre' => 'Prof. Juan Carlos Blanco Pérez', 'coordinador_cedula' => 'V-12.345.678'],
    ];

    $candidatos = [
        ['user_id' => 14, 'nombre' => 'Dr. Marcos Peña Colmenares', 'cedula' => 'V-11.234.567'],
        ['user_id' => 21, 'nombre' => 'Prof. Elena Carolina Rivas Mendoza', 'cedula' => 'V-14.230.890'],
        ['user_id' => 22, 'nombre' => 'Prof. Juan Carlos Blanco Pérez', 'cedula' => 'V-12.345.678'],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'Gestión de Carreras y Coordinadores',
    'descripcion' => 'Registro, actualización de carreras académicas y designación del coordinador responsable.',
    'fecha' => 'Soporte Técnico Central',
])

{{-- Listado de carreras con acciones modales y paginación --}}
<section aria-labelledby="saCareersTableTitle" class="bg-white rounded-xl border-[1.5px] border-border-primary shadow-panel overflow-hidden">
    <div class="coord-header-bar px-5 py-4 border-b border-border-primary">
        <div class="min-w-0">
            <h2 id="saCareersTableTitle" class="text-base font-extrabold text-unefa-navy">Carreras Registradas y Coordinación</h2>
            <p class="text-xs text-text-muted mt-0.5">Registra nuevas carreras, edita sus datos o designa un coordinador desde los accesos directos.</p>
        </div>
        <div class="coord-header-actions">
            <button
                type="button"
                command="show-modal"
                commandfor="saAssignCoordDialog"
                class="px-4 py-2 rounded-lg bg-white border-[1.5px] border-unefa-navy text-unefa-navy text-xs font-extrabold cursor-pointer hover:bg-unefa-navy hover:text-white whitespace-nowrap"
            >
                Asignar Coordinador
            </button>
            <button
                type="button"
                command="show-modal"
                commandfor="saCreateCareerDialog"
                class="px-4 py-2 rounded-lg bg-unefa-gold text-unefa-navy border-[1.5px] border-unefa-gold-dark text-xs font-extrabold cursor-pointer hover:bg-unefa-gold-light whitespace-nowrap"
            >
                + Nueva Carrera
            </button>
        </div>
    </div>

    <div class="coord-table-wrap" tabindex="0" role="region" aria-labelledby="saCareersTableTitle">
        <table class="coord-table text-left text-xs">
            <caption class="sr-only">Carreras académicas registradas en el sistema</caption>
            <thead class="bg-bg-secondary text-text-muted uppercase font-bold">
                <tr>
                    <th scope="col" class="px-4 py-3">Código</th>
                    <th scope="col" class="px-4 py-3">Carrera</th>
                    <th scope="col" class="px-4 py-3">Coordinador Actual</th>
                    <th scope="col" class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-primary">
                @foreach($carreras as $carrera)
                    <tr>
                        <th scope="row" class="px-4 py-3 font-mono font-bold text-unefa-blue">{{ $carrera['codigo'] }}</th>
                        <td data-label="Carrera" class="px-4 py-3 font-bold text-unefa-navy">{{ $carrera['nombre'] }}</td>
                        <td data-label="Coordinador" class="px-4 py-3">
                            @if($carrera['coordinador_nombre'])
                                <div>
                                    <span class="block font-semibold text-unefa-navy">{{ $carrera['coordinador_nombre'] }}</span>
                                    <span class="block font-mono text-[0.7rem] text-text-muted">{{ $carrera['coordinador_cedula'] }}</span>
                                </div>
                            @else
                                <span class="px-2.5 py-1 rounded-full bg-[#ffdad6] text-[#93000a] font-extrabold">Sin asignar</span>
                            @endif
                        </td>
                        <td data-label="Acciones" class="coord-cell-actions px-4 py-3 text-right">
                            <button
                                type="button"
                                data-open-sa-edit-career
                                data-career-id="{{ $carrera['id'] }}"
                                data-career-code="{{ $carrera['codigo'] }}"
                                data-career-name="{{ $carrera['nombre'] }}"
                                class="min-h-[2.5rem] px-3.5 py-1.5 rounded-lg bg-unefa-navy text-white font-bold cursor-pointer hover:bg-unefa-navy-soft"
                            >
                                Editar
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.dashboard.table-pagination', ['perPage' => 4, 'ariaLabel' => 'Paginación de carreras'])
</section>

{{-- Modal: Registrar nueva carrera --}}
<dialog
    id="saCreateCareerDialog"
    closedby="any"
    aria-labelledby="saCreateCareerTitle"
    class="m-auto w-[min(92vw,28rem)] rounded-xl border-2 border-unefa-navy bg-white p-6 text-text-primary shadow-2xl"
>
    <div class="flex items-start justify-between gap-4 pb-3 border-b border-border-primary">
        <div>
            <h2 id="saCreateCareerTitle" class="text-lg font-black text-unefa-navy">Registrar Nueva Carrera</h2>
            <p class="text-xs text-text-muted mt-0.5">Crea una nueva oferta académica con código institucional único.</p>
        </div>
        <button type="button" data-close-dialog="saCreateCareerDialog" aria-label="Cerrar ventana" class="text-xl font-bold text-text-muted hover:text-unefa-navy bg-transparent border-0 cursor-pointer">×</button>
    </div>

    {{-- TODO(backend): insertar registro en career (career_code, career_name, coordinator_id) --}}
    <form method="POST" action="{{ route('super-admin.carreras.store') }}" class="mt-4 flex flex-col gap-4 text-xs">
        @csrf
        <div>
            <label for="saCareerCode" class="block font-bold text-text-secondary mb-1">Código de Carrera</label>
            <input id="saCareerCode" name="career_code" type="text" maxlength="20" required placeholder="Ej: CIV-ING" class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
        </div>
        <div>
            <label for="saCareerName" class="block font-bold text-text-secondary mb-1">Nombre de la Carrera</label>
            <input id="saCareerName" name="career_name" type="text" maxlength="100" required placeholder="Ej: Ingeniería Civil" class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
        </div>
        <div>
            <label for="saCareerCoordOpt" class="block font-bold text-text-secondary mb-1">Coordinador Inicial (Opcional)</label>
            <select id="saCareerCoordOpt" name="coordinator_id" class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
                <option value="">Sin asignar por ahora</option>
                @foreach($candidatos as $c)
                    <option value="{{ $c['user_id'] }}">{{ $c['nombre'] }} ({{ $c['cedula'] }})</option>
                @endforeach
            </select>
        </div>

        <div class="coord-form-actions pt-2 border-t border-border-primary">
            <button type="button" data-close-dialog="saCreateCareerDialog" class="min-h-[2.75rem] px-4 py-2 rounded-lg bg-white border border-border-primary text-unefa-navy font-bold cursor-pointer hover:bg-bg-secondary">
                Cancelar
            </button>
            <button type="submit" class="min-h-[2.75rem] px-5 py-2 rounded-lg bg-unefa-navy text-white font-extrabold cursor-pointer hover:bg-unefa-navy-soft">
                Registrar Carrera
            </button>
        </div>
    </form>
</dialog>

{{-- Modal: Asignar coordinador --}}
<dialog
    id="saAssignCoordDialog"
    closedby="any"
    aria-labelledby="saAssignCoordTitle"
    class="m-auto w-[min(92vw,28rem)] rounded-xl border-2 border-unefa-navy bg-white p-6 text-text-primary shadow-2xl"
>
    <div class="flex items-start justify-between gap-4 pb-3 border-b border-border-primary">
        <div>
            <h2 id="saAssignCoordTitle" class="text-lg font-black text-unefa-navy">Asignar Coordinador de Carrera</h2>
            <p class="text-xs text-text-muted mt-0.5">Asigna o reemplaza al coordinador responsable de una carrera.</p>
        </div>
        <button type="button" data-close-dialog="saAssignCoordDialog" aria-label="Cerrar ventana" class="text-xl font-bold text-text-muted hover:text-unefa-navy bg-transparent border-0 cursor-pointer">×</button>
    </div>

    {{-- TODO(backend): actualizar career.coordinator_id, activar user_role (role_id = 3) y validar PIN si aplica --}}
    <form method="POST" action="{{ route('super-admin.coordinadores.asignar') }}" class="mt-4 flex flex-col gap-4 text-xs">
        @csrf
        <div>
            <label for="saAssignCareerId" class="block font-bold text-text-secondary mb-1">Carrera</label>
            <select id="saAssignCareerId" name="career_id" required class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
                @foreach($carreras as $carrera)
                    <option value="{{ $carrera['id'] }}">{{ $carrera['codigo'] }} — {{ $carrera['nombre'] }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="saAssignUserId" class="block font-bold text-text-secondary mb-1">Usuario a Designar</label>
            <select id="saAssignUserId" name="coordinator_id" required class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
                @foreach($candidatos as $c)
                    <option value="{{ $c['user_id'] }}">{{ $c['nombre'] }} ({{ $c['cedula'] }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="saAssignPin" class="block font-bold text-text-secondary mb-1">PIN de Autorización (si aplica)</label>
            <input id="saAssignPin" name="security_pin" type="password" inputmode="numeric" minlength="4" maxlength="8" autocomplete="one-time-code" placeholder="Opcional según política" class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
        </div>

        <div class="coord-form-actions pt-2 border-t border-border-primary">
            <button type="button" data-close-dialog="saAssignCoordDialog" class="min-h-[2.75rem] px-4 py-2 rounded-lg bg-white border border-border-primary text-unefa-navy font-bold cursor-pointer hover:bg-bg-secondary">
                Cancelar
            </button>
            <button type="submit" class="min-h-[2.75rem] px-5 py-2 rounded-lg bg-unefa-navy text-white font-extrabold cursor-pointer hover:bg-unefa-navy-soft">
                Guardar Asignación
            </button>
        </div>
    </form>
</dialog>

{{-- Modal: Editar carrera existente --}}
<dialog
    id="saEditCareerDialog"
    closedby="any"
    aria-labelledby="saEditCareerTitle"
    class="m-auto w-[min(92vw,28rem)] rounded-xl border-2 border-unefa-navy bg-white p-6 text-text-primary shadow-2xl"
>
    <div class="flex items-start justify-between gap-4 pb-3 border-b border-border-primary">
        <div>
            <h2 id="saEditCareerTitle" class="text-lg font-black text-unefa-navy">Editar Carrera</h2>
            <p class="text-xs text-text-muted mt-0.5">Actualiza el código o nombre oficial de la carrera seleccionada.</p>
        </div>
        <button type="button" data-close-dialog="saEditCareerDialog" aria-label="Cerrar ventana" class="text-xl font-bold text-text-muted hover:text-unefa-navy bg-transparent border-0 cursor-pointer">×</button>
    </div>

    {{-- TODO(backend): actualizar career_code y career_name en career --}}
    <form method="POST" action="{{ route('super-admin.carreras.update') }}" class="mt-4 flex flex-col gap-4 text-xs">
        @csrf
        <input type="hidden" id="saEditCareerId" name="career_id" value="">
        <div>
            <label for="saEditCareerCode" class="block font-bold text-text-secondary mb-1">Código de Carrera</label>
            <input id="saEditCareerCode" name="career_code" type="text" maxlength="20" required class="h-11 w-full rounded-lg border border-border-primary px-3 font-mono bg-white">
        </div>
        <div>
            <label for="saEditCareerName" class="block font-bold text-text-secondary mb-1">Nombre de la Carrera</label>
            <input id="saEditCareerName" name="career_name" type="text" maxlength="100" required class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
        </div>

        <div class="coord-form-actions pt-2 border-t border-border-primary">
            <button type="button" data-close-dialog="saEditCareerDialog" class="min-h-[2.75rem] px-4 py-2 rounded-lg bg-white border border-border-primary text-unefa-navy font-bold cursor-pointer hover:bg-bg-secondary">
                Cancelar
            </button>
            <button type="submit" class="min-h-[2.75rem] px-5 py-2 rounded-lg bg-unefa-navy text-white font-extrabold cursor-pointer hover:bg-unefa-navy-soft">
                Guardar Cambios
            </button>
        </div>
    </form>
</dialog>
