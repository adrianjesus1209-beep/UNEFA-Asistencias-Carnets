{{-- Gestión de PIN de seguridad y códigos de verificación 2FA mediante modales (user_account + verification_code) --}}
@php
    $usuariosPin = [
        ['user_id' => 1, 'nombre' => 'Administrador Principal', 'cedula' => 'V-00.000.000', 'rol' => 'Super Administrador', 'tiene_pin' => false, 'pin_updated_at' => 'No configurado', 'pin_expires_at' => '—'],
        ['user_id' => 10, 'nombre' => 'Gral. Rafael Eduardo Mendoza', 'cedula' => 'V-09.845.210', 'rol' => 'Director', 'tiene_pin' => true, 'pin_updated_at' => '2026-11-01 09:15', 'pin_expires_at' => '2027-02-01 09:15'],
        ['user_id' => 14, 'nombre' => 'Dr. Marcos Peña Colmenares', 'cedula' => 'V-11.234.567', 'rol' => 'Coordinador', 'tiene_pin' => true, 'pin_updated_at' => '2026-10-12 14:20', 'pin_expires_at' => '2027-01-12 14:20'],
        ['user_id' => 21, 'nombre' => 'Prof. Elena Carolina Rivas', 'cedula' => 'V-14.230.890', 'rol' => 'Coordinador', 'tiene_pin' => true, 'pin_updated_at' => '2026-11-20 11:05', 'pin_expires_at' => '2027-02-20 11:05'],
        ['user_id' => 22, 'nombre' => 'Prof. Juan Carlos Blanco', 'cedula' => 'V-12.345.678', 'rol' => 'Docente', 'tiene_pin' => false, 'pin_updated_at' => 'No configurado', 'pin_expires_at' => '—'],
    ];

    $codigosVerificacion = [
        ['id' => 51, 'usuario' => 'Gral. Rafael Mendoza', 'tipo' => '2FA_Login', 'tipo_label' => 'Acceso 2FA', 'codigo' => '849201', 'expires_at' => '2026-12-16 23:55', 'is_used' => false],
        ['id' => 52, 'usuario' => 'Dr. Marcos Peña', 'tipo' => 'Pin_Reset', 'tipo_label' => 'Reinicio de PIN', 'codigo' => '310492', 'expires_at' => '2026-12-16 23:45', 'is_used' => true],
        ['id' => 53, 'usuario' => 'Prof. Elena Rivas', 'tipo' => '2FA_Login', 'tipo_label' => 'Acceso 2FA', 'codigo' => '672184', 'expires_at' => '2026-12-16 23:58', 'is_used' => false],
        ['id' => 54, 'usuario' => 'Administrador Principal', 'tipo' => 'Pin_Reset', 'tipo_label' => 'Reinicio de PIN', 'codigo' => '509123', 'expires_at' => '2026-12-16 21:10', 'is_used' => true],
        ['id' => 55, 'usuario' => 'Prof. Juan Blanco', 'tipo' => '2FA_Login', 'tipo_label' => 'Acceso 2FA', 'codigo' => '194820', 'expires_at' => '2026-12-16 20:00', 'is_used' => true],
    ];
@endphp

@include('partials.dashboard.page-header', [
    'titulo' => 'PIN de Seguridad y Verificación 2FA',
    'descripcion' => 'Consulta y restablecimiento de PIN institucional y control de vigencia de códigos de verificación.',
    'fecha' => 'Control de Seguridad',
])

{{-- KPIs simétricos --}}
<section aria-label="Resumen de seguridad de credenciales" class="coord-kpi-grid-3">
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'PINs Configurados',
        'valor' => '3',
        'subtitulo' => 'Autoridades con clave secundaria',
        'borde' => 'border-t-unefa-green',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Sin PIN Asignado',
        'valor' => '2',
        'subtitulo' => 'Pendientes de configuración',
        'borde' => 'border-t-unefa-gold',
        'tamanoValor' => 'text-2xl',
    ])
    @include('partials.dashboard.kpi-card', [
        'titulo' => 'Códigos 2FA / PIN Activos',
        'valor' => '2',
        'subtitulo' => 'Vigentes sin utilizar',
        'borde' => 'border-t-unefa-blue',
        'tamanoValor' => 'text-2xl',
    ])
</section>

{{-- Control de PIN y Códigos de Verificación en Pestañas --}}
<section data-tabs aria-label="Control de PIN y códigos de verificación" class="bg-white rounded-xl border-[1.5px] border-border-primary shadow-panel overflow-hidden">
    <div role="tablist" aria-label="Gestión de PIN y códigos 2FA" class="unefa-tablist unefa-tablist-2">
        <button
            type="button"
            id="saPinStatusTab"
            role="tab"
            aria-selected="true"
            aria-controls="saPinStatusPanel"
            tabindex="0"
            class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
        >
            PIN de Seguridad por Usuario
        </button>
        <button
            type="button"
            id="saCodesTab"
            role="tab"
            aria-selected="false"
            aria-controls="saCodesPanel"
            tabindex="-1"
            class="tab-btn min-h-[2.75rem] py-3 px-4 text-xs font-extrabold text-text-muted cursor-pointer"
        >
            Códigos de Verificación 2FA
        </button>
    </div>

    {{-- Panel 1: Estado actual de PINs por usuario --}}
    <div id="saPinStatusPanel" role="tabpanel" aria-labelledby="saPinStatusTab">
        <div class="coord-header-bar px-5 py-4 border-b border-border-primary">
            <div class="min-w-0">
                <h2 id="saPinStatusTableTitle" class="text-base font-extrabold text-unefa-navy">Estado de PIN por Usuario</h2>
                <p class="text-xs text-text-muted mt-0.5">Consulta última actualización, vigencia y restablece el PIN secundario.</p>
            </div>
            <div class="coord-header-actions">
                <button
                    type="button"
                    command="show-modal"
                    commandfor="saPinResetDialog"
                    class="px-4 py-2 rounded-lg bg-unefa-gold text-unefa-navy border-[1.5px] border-unefa-gold-dark text-xs font-extrabold cursor-pointer hover:bg-unefa-gold-light whitespace-nowrap"
                >
                    Restablecer PIN
                </button>
            </div>
        </div>

        <div class="coord-table-wrap" tabindex="0" role="region" aria-labelledby="saPinStatusTableTitle">
            <table class="coord-table text-left text-xs">
                <caption class="sr-only">Vigencia y actualización del PIN de seguridad por usuario</caption>
                <thead class="bg-bg-secondary text-text-muted uppercase font-bold">
                    <tr>
                        <th scope="col" class="px-4 py-3">Usuario</th>
                        <th scope="col" class="px-4 py-3">Cédula</th>
                        <th scope="col" class="px-4 py-3">Rol</th>
                        <th scope="col" class="px-4 py-3">Estado</th>
                        <th scope="col" class="px-4 py-3">Actualizado</th>
                        <th scope="col" class="px-4 py-3">Vencimiento</th>
                        <th scope="col" class="px-4 py-3 text-right">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-primary">
                    @foreach($usuariosPin as $u)
                        <tr>
                            <th scope="row" class="px-4 py-3 font-bold text-unefa-navy">{{ $u['nombre'] }}</th>
                            <td data-label="Cédula" class="px-4 py-3 font-mono text-text-secondary">{{ $u['cedula'] }}</td>
                            <td data-label="Rol" class="px-4 py-3">{{ $u['rol'] }}</td>
                            <td data-label="Estado" class="px-4 py-3">
                                @if($u['tiene_pin'])
                                    <span class="px-2.5 py-1 rounded-full bg-[#d1fae5] text-[#065f46] font-extrabold">Configurado</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-unefa-gold/20 text-unefa-gold-dark font-extrabold">Sin PIN</span>
                                @endif
                            </td>
                            <td data-label="Actualizado" class="px-4 py-3 font-mono text-text-secondary">{{ $u['pin_updated_at'] }}</td>
                            <td data-label="Vencimiento" class="px-4 py-3 font-mono text-text-secondary">{{ $u['pin_expires_at'] }}</td>
                            <td data-label="Acción" class="coord-cell-actions px-4 py-3 text-right">
                                <button
                                    type="button"
                                    data-open-sa-pin-reset
                                    data-user-id="{{ $u['user_id'] }}"
                                    class="min-h-[2.5rem] px-3 py-1.5 rounded-lg bg-unefa-navy text-white font-bold cursor-pointer hover:bg-unefa-navy-soft"
                                >
                                    Restablecer
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.dashboard.table-pagination', ['perPage' => 4, 'ariaLabel' => 'Paginación de usuarios con PIN'])
    </div>

    {{-- Panel 2: Códigos de verificación emitidos --}}
    <div id="saCodesPanel" role="tabpanel" aria-labelledby="saCodesTab" hidden class="hidden">
        <div class="coord-header-bar px-5 py-4 border-b border-border-primary">
            <div class="min-w-0">
                <h2 id="saCodesTableTitle" class="text-base font-extrabold text-unefa-navy">Códigos de Verificación Emitidos</h2>
                <p class="text-xs text-text-muted mt-0.5">Control de vigencia e invalidación de códigos para acceso 2FA o reinicio de PIN.</p>
            </div>
            <div class="coord-header-actions">
                <button
                    type="button"
                    command="show-modal"
                    commandfor="saGenCodeDialog"
                    class="px-4 py-2 rounded-lg bg-unefa-navy text-white text-xs font-extrabold cursor-pointer hover:bg-unefa-navy-soft whitespace-nowrap"
                >
                    + Generar Código
                </button>
            </div>
        </div>

        <div class="coord-table-wrap" tabindex="0" role="region" aria-labelledby="saCodesTableTitle">
            <table class="coord-table text-left text-xs">
                <caption class="sr-only">Códigos de verificación 2FA y restablecimiento de PIN</caption>
                <thead class="bg-bg-secondary text-text-muted uppercase font-bold">
                    <tr>
                        <th scope="col" class="px-4 py-3">Usuario</th>
                        <th scope="col" class="px-4 py-3">Tipo</th>
                        <th scope="col" class="px-4 py-3">Código</th>
                        <th scope="col" class="px-4 py-3">Expira</th>
                        <th scope="col" class="px-4 py-3">Estado</th>
                        <th scope="col" class="px-4 py-3 text-right">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-primary">
                    @foreach($codigosVerificacion as $code)
                        <tr>
                            <th scope="row" class="px-4 py-3 font-bold text-unefa-navy">{{ $code['usuario'] }}</th>
                            <td data-label="Tipo" class="px-4 py-3">{{ $code['tipo_label'] }}</td>
                            <td data-label="Código" class="px-4 py-3 font-mono font-bold text-unefa-blue">{{ $code['codigo'] }}</td>
                            <td data-label="Expira" class="px-4 py-3 font-mono text-text-secondary">{{ $code['expires_at'] }}</td>
                            <td data-label="Estado" class="px-4 py-3">
                                @if($code['is_used'])
                                    <span class="px-2.5 py-1 rounded-full bg-bg-tertiary text-text-muted font-extrabold">Utilizado</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-[#d1fae5] text-[#065f46] font-extrabold">Vigente</span>
                                @endif
                            </td>
                            <td data-label="Acción" class="coord-cell-actions px-4 py-3 text-right">
                                @if(!$code['is_used'])
                                    {{-- TODO(backend): marcar verification_code.is_used = 1 --}}
                                    <form method="POST" action="{{ route('super-admin.seguridad.codigo-invalidar') }}" class="inline-flex">
                                        @csrf
                                        <input type="hidden" name="code_id" value="{{ $code['id'] }}">
                                        <button type="submit" class="min-h-[2.5rem] px-3 py-1 rounded-lg bg-[#ffdad6] text-[#93000a] font-bold cursor-pointer hover:bg-unefa-red hover:text-white">
                                            Invalidar
                                        </button>
                                    </form>
                                @else
                                    <span class="font-mono text-[0.7rem] text-text-muted">Cerrado</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.dashboard.table-pagination', ['perPage' => 4, 'ariaLabel' => 'Paginación de códigos de verificación'])
    </div>
</section>

{{-- Modal: Asignar o restablecer PIN --}}
<dialog
    id="saPinResetDialog"
    closedby="any"
    aria-labelledby="saPinResetTitle"
    class="m-auto w-[min(92vw,28rem)] rounded-xl border-2 border-unefa-navy bg-white p-6 text-text-primary shadow-2xl"
>
    <div class="flex items-start justify-between gap-4 pb-3 border-b border-border-primary">
        <div>
            <h2 id="saPinResetTitle" class="text-lg font-black text-unefa-navy">Asignar o Restablecer PIN</h2>
            <p class="text-xs text-text-muted mt-0.5">Define un nuevo PIN secundario y su fecha de expiración.</p>
        </div>
        <button type="button" data-close-dialog="saPinResetDialog" aria-label="Cerrar ventana" class="text-xl font-bold text-text-muted hover:text-unefa-navy bg-transparent border-0 cursor-pointer">×</button>
    </div>

    {{-- TODO(backend): cifrar new_pin en user_account.security_pin_hash y actualizar pin_expires_at y pin_updated_at --}}
    <form method="POST" action="{{ route('super-admin.seguridad.pin-reset') }}" class="mt-4 flex flex-col gap-4 text-xs">
        @csrf
        <div>
            <label for="saPinUser" class="block font-bold text-text-secondary mb-1">Usuario</label>
            <select id="saPinUser" name="user_id" required class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
                @foreach($usuariosPin as $u)
                    <option value="{{ $u['user_id'] }}">{{ $u['nombre'] }} ({{ $u['cedula'] }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="saNewPin" class="block font-bold text-text-secondary mb-1">Nuevo PIN (4 a 8 dígitos)</label>
            <input id="saNewPin" name="new_pin" type="password" inputmode="numeric" minlength="4" maxlength="8" required autocomplete="new-password" placeholder="Ej: 482910" class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
        </div>
        <div>
            <label for="saPinExpires" class="block font-bold text-text-secondary mb-1">Fecha de Expiración</label>
            <input id="saPinExpires" name="pin_expires_at" type="datetime-local" required class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
        </div>

        <div class="coord-form-actions pt-2 border-t border-border-primary">
            <button type="button" data-close-dialog="saPinResetDialog" class="min-h-[2.75rem] px-4 py-2 rounded-lg bg-white border border-border-primary text-unefa-navy font-bold cursor-pointer hover:bg-bg-secondary">
                Cancelar
            </button>
            <button type="submit" class="min-h-[2.75rem] px-5 py-2 rounded-lg bg-unefa-navy text-white font-extrabold cursor-pointer hover:bg-unefa-navy-soft">
                Guardar Nuevo PIN
            </button>
        </div>
    </form>
</dialog>

{{-- Modal: Emitir código de verificación --}}
<dialog
    id="saGenCodeDialog"
    closedby="any"
    aria-labelledby="saGenCodeTitle"
    class="m-auto w-[min(92vw,28rem)] rounded-xl border-2 border-unefa-navy bg-white p-6 text-text-primary shadow-2xl"
>
    <div class="flex items-start justify-between gap-4 pb-3 border-b border-border-primary">
        <div>
            <h2 id="saGenCodeTitle" class="text-lg font-black text-unefa-navy">Emitir Código de Verificación</h2>
            <p class="text-xs text-text-muted mt-0.5">Genera un código temporal para acceso en dos pasos o restablecimiento de PIN.</p>
        </div>
        <button type="button" data-close-dialog="saGenCodeDialog" aria-label="Cerrar ventana" class="text-xl font-bold text-text-muted hover:text-unefa-navy bg-transparent border-0 cursor-pointer">×</button>
    </div>

    {{-- TODO(backend): insertar en verification_code (user_id, code, code_type, expires_at, is_used = 0) --}}
    <form method="POST" action="{{ route('super-admin.seguridad.codigo-generar') }}" class="mt-4 flex flex-col gap-4 text-xs">
        @csrf
        <div>
            <label for="saCodeUser" class="block font-bold text-text-secondary mb-1">Usuario Destinatario</label>
            <select id="saCodeUser" name="user_id" required class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
                @foreach($usuariosPin as $u)
                    <option value="{{ $u['user_id'] }}">{{ $u['nombre'] }} ({{ $u['cedula'] }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="saCodeType" class="block font-bold text-text-secondary mb-1">Tipo de Verificación</label>
            <select id="saCodeType" name="code_type" required class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
                <option value="2FA_Login">Acceso en dos pasos (2FA)</option>
                <option value="Pin_Reset">Restablecimiento de PIN</option>
            </select>
        </div>
        <div>
            <label for="saCodeVigencia" class="block font-bold text-text-secondary mb-1">Vigencia (minutos)</label>
            <input id="saCodeVigencia" name="ttl_minutes" type="number" min="5" max="60" value="15" required class="h-11 w-full rounded-lg border border-border-primary px-3 bg-white">
        </div>

        <div class="coord-form-actions pt-2 border-t border-border-primary">
            <button type="button" data-close-dialog="saGenCodeDialog" class="min-h-[2.75rem] px-4 py-2 rounded-lg bg-white border border-border-primary text-unefa-navy font-bold cursor-pointer hover:bg-bg-secondary">
                Cancelar
            </button>
            <button type="submit" class="min-h-[2.75rem] px-5 py-2 rounded-lg bg-unefa-navy text-white font-extrabold cursor-pointer hover:bg-unefa-navy-soft">
                Generar Código
            </button>
        </div>
    </form>
</dialog>
