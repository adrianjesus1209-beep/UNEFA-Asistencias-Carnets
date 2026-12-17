{{-- Gestión de carreras y asignación de coordinadores (career + user_role role_id = 3) --}}
@include('partials.dashboard.coord-responsive-styles')

@php
    $carreras = [
        [
            'id' => 1,
            'codigo' => 'SYS-ING',
            'nombre' => 'Ingeniería de Sistemas',
            'coordinator_id' => null,
            'coordinador_nombre' => null,
            'coordinador_cedula' => null,
        ],
        [
            'id' => 2,
            'codigo' => 'TEL-ING',
            'nombre' => 'Ingeniería de Telecomunicaciones',
            'coordinator_id' => 14,
            'coordinador_nombre' => 'Dr. Marcos Peña Colmenares',
            'coordinador_cedula' => 'V-11.234.567',
        ],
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

{{-- Formularios simétricos: Registrar carrera | Asignar coordinador --}}
<div class="coord-two-col">
    <section aria-labelledby="saCreateCareerTitle" class="coord-panel bg-white rounded-xl border-[1.5px] border-border-primary shadow-panel p-5 space-y-4">
        <div>
            <h2 id="saCreateCareerTitle" class="text-base font-extrabold text-unefa-navy">Registrar Nueva Carrera</h2>
            <p class="text-xs text-text-muted mt-0.5">Crea una nueva oferta académica con código institucional único.</p>
        </div>

        {{-- TODO(backend): insertar registro en career (career_code, career_name, coordinator_id) --}}
        <form method="POST" action="{{ route('super-admin.carreras.store') }}" class="coord-panel-body flex flex-col justify-between gap-4 text-xs">
            @csrf
            <div class="space-y-3">
                <div>
                    <label for="saCareerCode" class="block font-bold text-text-secondary mb-1">Código de Carrera</label>
                    <input id="saCareerCode" name="career_code" type="text" maxlength="20" required placeholder="Ej: MEC-ING" class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
                </div>
                <div>
                    <label for="saCareerName" class="block font-bold text-text-secondary mb-1">Nombre de la Carrera</label>
                    <input id="saCareerName" name="career_name" type="text" maxlength="100" required placeholder="Ej: Ingeniería Mecánica" class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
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
            </div>

            <div class="flex justify-end pt-1">
                <button type="submit" class="min-h-[2.75rem] w-full sm:w-auto px-5 py-2 rounded-lg bg-unefa-navy text-white font-extrabold cursor-pointer hover:bg-unefa-navy-soft">
                    Registrar Carrera
                </button>
            </div>
        </form>
    </section>

    <section aria-labelledby="saAssignCoordTitle" class="coord-panel bg-white rounded-xl border-[1.5px] border-border-primary shadow-panel p-5 space-y-4">
        <div>
            <h2 id="saAssignCoordTitle" class="text-base font-extrabold text-unefa-navy">Asignar Coordinador de Carrera</h2>
            <p class="text-xs text-text-muted mt-0.5">Asigna o reemplaza al coordinador responsable y habilita su acceso de gestión.</p>
        </div>

        {{-- TODO(backend): actualizar career.coordinator_id, activar user_role (role_id = 3) y validar PIN si aplica --}}
        <form method="POST" action="{{ route('super-admin.coordinadores.asignar') }}" class="coord-panel-body flex flex-col justify-between gap-4 text-xs">
            @csrf
            <div class="space-y-3">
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
            </div>

            <div class="flex justify-end pt-1">
                <button type="submit" class="min-h-[2.75rem] w-full sm:w-auto px-5 py-2 rounded-lg bg-unefa-navy text-white font-extrabold cursor-pointer hover:bg-unefa-navy-soft">
                    Guardar Asignación
                </button>
            </div>
        </form>
    </section>
</div>

{{-- Listado y edición directa de carreras --}}
<section aria-labelledby="saCareersTableTitle" class="bg-white rounded-xl border-[1.5px] border-border-primary shadow-panel overflow-hidden">
    <div class="px-5 py-4 border-b border-border-primary">
        <h2 id="saCareersTableTitle" class="text-base font-extrabold text-unefa-navy">Carreras Registradas y Edición Rápida</h2>
    </div>

    <div class="coord-table-wrap" tabindex="0" role="region" aria-labelledby="saCareersTableTitle">
        <table class="coord-table text-left text-xs">
            <caption class="sr-only">Carreras académicas registradas en el sistema</caption>
            <thead class="bg-bg-secondary text-text-muted uppercase font-bold">
                <tr>
                    <th scope="col" class="px-4 py-3">Código</th>
                    <th scope="col" class="px-4 py-3">Carrera</th>
                    <th scope="col" class="px-4 py-3">Coordinador Actual</th>
                    <th scope="col" class="px-4 py-3 text-right">Editar Carrera</th>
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
                        <td data-label="Editar" class="coord-cell-actions px-4 py-3 text-right">
                            {{-- TODO(backend): actualizar career_code y career_name en career --}}
                            <form method="POST" action="{{ route('super-admin.carreras.update') }}" class="coord-action-form inline-flex flex-wrap items-center justify-end gap-1.5">
                                @csrf
                                <input type="hidden" name="career_id" value="{{ $carrera['id'] }}">
                                <input
                                    type="text"
                                    name="career_code"
                                    value="{{ $carrera['codigo'] }}"
                                    required
                                    aria-label="Código de {{ $carrera['nombre'] }}"
                                    class="w-28 min-h-[2.5rem] rounded-lg border border-border-primary px-2.5 py-1 font-mono text-xs bg-white"
                                >
                                <input
                                    type="text"
                                    name="career_name"
                                    value="{{ $carrera['nombre'] }}"
                                    required
                                    aria-label="Nombre de {{ $carrera['nombre'] }}"
                                    class="w-40 min-h-[2.5rem] rounded-lg border border-border-primary px-2.5 py-1 text-xs bg-white"
                                >
                                <button type="submit" class="min-h-[2.5rem] px-3 py-1 rounded-lg bg-unefa-navy text-white font-bold cursor-pointer hover:bg-unefa-navy-soft">
                                    Actualizar
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
