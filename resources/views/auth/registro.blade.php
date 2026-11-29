@extends('layouts.public')

@section('title', 'Registro y Activación de Carnet Digital — Portal Oficial UNEFA')
@section('body-class', 'registro-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/common.css') }}">
    <link rel="stylesheet" href="{{ asset('css/registro.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/registro.js') }}" defer></script>
@endpush

@section('header')
    <header class="login-header">
        <a href="{{ route('landing') }}" class="login-brand" aria-label="Ir a la página principal">
            <div class="login-brand-logo">
                <img src="{{ asset('img/unefa-logo.webp') }}" alt="Logo UNEFA">
            </div>
            <div class="login-brand-text">
                <span class="login-brand-name">UNEFA</span>
                <span class="login-brand-sub">Portal Institucional</span>
            </div>
        </a>

        <a href="{{ route('landing') }}" class="login-nav-back" aria-label="Volver al inicio">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            <span>Volver al inicio</span>
        </a>
    </header>
@endsection

@section('content')
    <div class="registro-main">
        <div class="registro-card">
            <div class="registro-grid">

                {{-- PANEL IZQUIERDO --}}
                <div class="registro-panel-left">
                    <div class="panel-left-decor"></div>

                    <div class="panel-left-content">
                        <div class="institution-badge">
                            <div class="institution-logo-wrap">
                                <img src="{{ asset('img/unefa-logo.webp') }}" alt="Escudo UNEFA">
                            </div>
                            <div class="institution-text-wrap">
                                <span class="institution-country">República Bolivariana de Venezuela</span>
                                <span class="institution-name">UNEFA</span>
                            </div>
                        </div>

                        <div class="institution-divider"></div>

                        <div class="panel-left-titles">
                            <p class="panel-left-sub">Vicerrectorado Académico</p>
                            <h1 class="panel-left-title">
                                Registro y Activación de Carnet Digital
                            </h1>
                            <span class="badge-periodo">
                                Periodo Académico 2026-I
                            </span>
                            <p class="panel-left-desc">
                                Formulario centralizado para la asignación de matrícula estudiantil, selección de programa académico y acreditación del Carnet Digital y Control de Asistencias.
                            </p>
                        </div>

                        <div class="left-steps-wrap">
                            <div class="left-step-item active" id="leftStepIndicator1">
                                <span class="circle-step">1</span>
                                <div>
                                    <p class="step-text-title">Datos de Acceso e Identidad</p>
                                    <p class="step-text-desc">Cédula, correo y contraseña de seguridad</p>
                                </div>
                            </div>

                            <div class="left-step-item pending" id="leftStepIndicator2">
                                <span class="circle-step">2</span>
                                <div>
                                    <p class="step-text-title">Programa Académico</p>
                                    <p class="step-text-desc">Selección de carrera o postgrado</p>
                                </div>
                            </div>

                            <div class="left-step-item pending" id="leftStepIndicator3">
                                <span class="circle-step">3</span>
                                <div>
                                    <p class="step-text-title">Sede y Ubicación</p>
                                    <p class="step-text-desc">Núcleo regional y domicilio</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="panel-left-footer">
                        <div class="panel-left-meta-row">
                            <span class="panel-left-meta-label">Módulo de Carnetización</span>
                            <span class="panel-left-meta-version">REG-UNEFA V2.4.0</span>
                        </div>
                        <p class="panel-left-legal-text">
                            Trámite universitario oficial. La información suministrada tiene carácter de Declaración Jurada conforme a las leyes de la República.
                        </p>
                    </div>
                </div>

                {{-- PANEL DERECHO --}}
                <div class="registro-panel-right">
                    <div>
                        <div class="terminal-header">
                            <span class="terminal-indicator-dot"></span>
                            <span class="terminal-title">Terminal de Registro Estudiantil</span>
                        </div>

                        <div class="step-pills-grid" id="stepPillsContainer">
                            <div class="step-pill active" id="stepPill1">
                                <span class="step-pill-number">Paso 01</span>
                                <span class="step-pill-title">Identidad</span>
                            </div>
                            <div class="step-pill pending" id="stepPill2">
                                <span class="step-pill-number">Paso 02</span>
                                <span class="step-pill-title">Académico</span>
                            </div>
                            <div class="step-pill pending" id="stepPill3">
                                <span class="step-pill-number">Paso 03</span>
                                <span class="step-pill-title">Sede</span>
                            </div>
                        </div>

                        {{-- Alerta general de errores del servidor --}}
                        @if($errors->any())
                            <div id="signupAlertBox" class="alert-box" role="alert">
                                <strong>Revise los datos ingresados:</strong>
                                <ul class="list-disc pl-4 mt-1">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @else
                            <div id="signupAlertBox" class="alert-box hidden" role="alert"></div>
                        @endif

                        {{-- Mensaje de éxito (si el controlador lo envía) --}}
                        @if(session('registro_guardado'))
                            <div class="success-card" id="signupSuccessCard">
                                <div class="success-icon-wrap">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="9 12 11.5 14.5 16 9.5"/></svg>
                                </div>
                                <div>
                                    <span class="success-badge">Expediente Validado</span>
                                    <h2 class="success-title">¡Registro Completado con Éxito!</h2>
                                    <p class="success-desc">{{ session('registro_guardado') }}</p>
                                </div>
                                <div>
                                    <a href="{{ route('login') }}" class="btn-step-submit" style="display: inline-flex; text-decoration: none;">
                                        <span>Ir al Inicio de Sesión</span>
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                                    </a>
                                </div>
                            </div>
                        @endif

                        {{-- Formulario Multi-Paso (ahora sí conectado) --}}
                        <form id="signupMultiForm"
                              method="POST"
                              action="{{ route('registro.post') }}"
                              novalidate>
                            @csrf

                            {{-- ── PASO 01: Identidad y Acceso ────────────────────── --}}
                            <div class="form-step" id="stepContainer1">
                                <div class="form-grid-2">
                                    <div class="form-group">
                                        <label class="form-label" for="reg_cedula">Cédula de Identidad *</label>
                                        <div class="input-cedula-group">
                                            <select id="reg_docType" name="nacionalidad" aria-label="Nacionalidad del documento">
                                                <option value="V" {{ old('nacionalidad', 'V') === 'V' ? 'selected' : '' }}>V-</option>
                                                <option value="E" {{ old('nacionalidad') === 'E' ? 'selected' : '' }}>E-</option>
                                            </select>
                                            <input
                                                type="text"
                                                id="reg_cedula"
                                                name="cedula"
                                                value="{{ old('cedula') }}"
                                                inputmode="numeric"
                                                maxlength="9"
                                                placeholder="28450123"
                                                pattern="[0-9]*"
                                                oninput="this.value = this.value.replace(/[^0-9]/g, '');"
                                                required
                                                autocomplete="username"
                                            />
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="reg_telefono">Teléfono Celular *</label>
                                        <input
                                            type="tel"
                                            id="reg_telefono"
                                            name="telefono"
                                            value="{{ old('telefono') }}"
                                            class="form-input"
                                            placeholder="04121234567"
                                            maxlength="11"
                                            oninput="this.value = this.value.replace(/[^0-9]/g, '');"
                                            required
                                            autocomplete="tel"
                                        />
                                    </div>
                                </div>

                                <div class="form-grid-2">
                                    <div class="form-group">
                                        <label class="form-label" for="reg_nombres">Nombres Completos *</label>
                                        <input
                                            type="text"
                                            id="reg_nombres"
                                            name="nombres"
                                            value="{{ old('nombres') }}"
                                            class="form-input"
                                            placeholder="Ej. Carlos Eduardo"
                                            required
                                            autocomplete="given-name"
                                        />
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="reg_apellidos">Apellidos Completos *</label>
                                        <input
                                            type="text"
                                            id="reg_apellidos"
                                            name="apellidos"
                                            value="{{ old('apellidos') }}"
                                            class="form-input"
                                            placeholder="Ej. González Márquez"
                                            required
                                            autocomplete="family-name"
                                        />
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="reg_email">Correo Electrónico *</label>
                                    <input
                                        type="email"
                                        id="reg_email"
                                        name="email"
                                        value="{{ old('email') }}"
                                        class="form-input"
                                        placeholder="estudiante@correo.com"
                                        required
                                        autocomplete="email"
                                    />
                                </div>

                                <div class="form-grid-2">
                                    <div class="form-group">
                                        <label class="form-label" for="reg_password">Contraseña (Mínimo 8 caracteres) *</label>
                                        <div class="input-password-group">
                                            <input
                                                type="password"
                                                id="reg_password"
                                                name="password"
                                                placeholder="••••••••••••"
                                                required
                                                autocomplete="new-password"
                                            />
                                            <button
                                                type="button"
                                                class="btn-toggle-pwd"
                                                aria-label="Alternar visibilidad de contraseña"
                                                onclick="toggleFieldPassword('reg_password', this)"
                                            >
                                                <svg class="icon-eye" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                <svg class="icon-eye-off" style="display: none;" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="reg_confirmPassword">Confirmar Contraseña *</label>
                                        <div class="input-password-group">
                                            <input
                                                type="password"
                                                id="reg_confirmPassword"
                                                name="password_confirmation"
                                                placeholder="Repita la contraseña institucional"
                                                required
                                                autocomplete="new-password"
                                            />
                                            <button
                                                type="button"
                                                class="btn-toggle-pwd"
                                                aria-label="Alternar visibilidad de confirmación de contraseña"
                                                onclick="toggleFieldPassword('reg_confirmPassword', this)"
                                            >
                                                <svg class="icon-eye" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                <svg class="icon-eye-off" style="display: none;" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- ── PASO 02: Programa Académico ───────────────────── --}}
                            <div class="form-step hidden" id="stepContainer2">
                                <div class="form-group">
                                    <label class="form-label" for="reg_nivel">Nivel de Estudio Académico *</label>
                                    <select id="reg_nivel" name="nivel" class="form-select" onchange="updateCareerOptions()" required>
                                        <option value="pregrado" {{ old('nivel', 'pregrado') === 'pregrado' ? 'selected' : '' }}>Pregrado (Ingeniería / Licenciatura / TSU)</option>
                                        <option value="postgrado" {{ old('nivel') === 'postgrado' ? 'selected' : '' }}>Postgrado (Especialización / Maestría / Doctorado)</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="reg_carrera">Carrera o Programa a Cursar *</label>
                                    <select id="reg_carrera" name="carrera" class="form-select" required>
                                        <optgroup label="Ingenierías (10 Semestres)">
                                            <option value="ING-SIS" {{ old('carrera') === 'ING-SIS' ? 'selected' : '' }}>Ingeniería de Sistemas</option>
                                            <option value="ING-TEL" {{ old('carrera') === 'ING-TEL' ? 'selected' : '' }}>Ingeniería de Telecomunicaciones</option>
                                            <option value="ING-MEC" {{ old('carrera') === 'ING-MEC' ? 'selected' : '' }}>Ingeniería Mecánica</option>
                                            <option value="ING-ELE" {{ old('carrera') === 'ING-ELE' ? 'selected' : '' }}>Ingeniería Electrónica</option>
                                        </optgroup>
                                        <optgroup label="Licenciaturas (8 Semestres)">
                                            <option value="LIC-AGM" {{ old('carrera') === 'LIC-AGM' ? 'selected' : '' }}>Licenciatura en Administración y Gestión Municipal</option>
                                            <option value="LIC-ADD" {{ old('carrera') === 'LIC-ADD' ? 'selected' : '' }}>Licenciatura en Administración de Desastres</option>
                                            <option value="LIC-ECO" {{ old('carrera') === 'LIC-ECO' ? 'selected' : '' }}>Licenciatura en Economía Social</option>
                                            <option value="LIC-EDU" {{ old('carrera') === 'LIC-EDU' ? 'selected' : '' }}>Licenciatura en Educación Integral</option>
                                        </optgroup>
                                        <optgroup label="Técnico Superior Universitario (6 Semestres)">
                                            <option value="TSU-ADS" {{ old('carrera') === 'TSU-ADS' ? 'selected' : '' }}>TSU en Análisis y Diseño de Sistemas / Datos</option>
                                        </optgroup>
                                    </select>
                                </div>

                                <div class="form-grid-2">
                                    <div class="form-group">
                                        <label class="form-label" for="reg_turno">Turno / Régimen Preferido *</label>
                                        <select id="reg_turno" name="turno" class="form-select" required>
                                            <option value="diurno" {{ old('turno', 'diurno') === 'diurno' ? 'selected' : '' }}>Diurno (Lunes a Viernes 7:00 AM - 1:00 PM)</option>
                                            <option value="nocturno" {{ old('turno') === 'nocturno' ? 'selected' : '' }}>Nocturno (Lunes a Viernes 5:00 PM - 9:30 PM)</option>
                                            <option value="sabados" {{ old('turno') === 'sabados' ? 'selected' : '' }}>Sabatino (Concentrado para Postgrado)</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="reg_condicion">Modalidad de Ingreso *</label>
                                        <select id="reg_condicion" name="condicion" class="form-select" required>
                                            <option value="curso_aprobado" {{ old('condicion', 'curso_aprobado') === 'curso_aprobado' ? 'selected' : '' }}>Curso Introductorio Aprobado / Regular</option>
                                            <option value="equivalencia" {{ old('condicion') === 'equivalencia' ? 'selected' : '' }}>Equivalencia / Traslado Institucional</option>
                                            <option value="convenio_fanb" {{ old('condicion') === 'convenio_fanb' ? 'selected' : '' }}>Convenio Militar FANB / Personal Activo</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="reg_promedio">Promedio de Notas de Bachillerato / Pregrado (Escala 1 al 20) *</label>
                                    <input
                                        type="number"
                                        id="reg_promedio"
                                        name="promedio"
                                        value="{{ old('promedio') }}"
                                        class="form-input"
                                        placeholder="16.50"
                                        step="0.01"
                                        min="1"
                                        max="20"
                                        required
                                    />
                                </div>
                            </div>

                            {{-- ── PASO 03: Sede y Ubicación ─────────────────────── --}}
                            <div class="form-step hidden" id="stepContainer3">
                                <div class="form-group">
                                    <label class="form-label" for="reg_sede">Núcleo / Sede de la UNEFA a Inscribirse *</label>
                                    <select id="reg_sede" name="sede" class="form-select" required>
                                        <option value="caracas_chuao" {{ old('sede', 'caracas_chuao') === 'caracas_chuao' ? 'selected' : '' }}>Sede Central Caracas (Chuao)</option>
                                        <option value="miranda_los_teques" {{ old('sede') === 'miranda_los_teques' ? 'selected' : '' }}>Núcleo Miranda — Los Teques</option>
                                        <option value="miranda_guatire" {{ old('sede') === 'miranda_guatire' ? 'selected' : '' }}>Extensión Miranda — Guatire</option>
                                        <option value="aragua_maracay" {{ old('sede') === 'aragua_maracay' ? 'selected' : '' }}>Núcleo Aragua — Maracay</option>
                                        <option value="carabobo_valencia" {{ old('sede') === 'carabobo_valencia' ? 'selected' : '' }}>Núcleo Carabobo — Valencia</option>
                                        <option value="zulia_maracaibo" {{ old('sede') === 'zulia_maracaibo' ? 'selected' : '' }}>Núcleo Zulia — Maracaibo</option>
                                        <option value="lara_barquisimeto" {{ old('sede') === 'lara_barquisimeto' ? 'selected' : '' }}>Núcleo Lara — Barquisimeto</option>
                                        <option value="tachira_san_cristobal" {{ old('sede') === 'tachira_san_cristobal' ? 'selected' : '' }}>Núcleo Táchira — San Cristóbal</option>
                                        <option value="anzoategui_san_tome" {{ old('sede') === 'anzoategui_san_tome' ? 'selected' : '' }}>Núcleo Anzoátegui — San Tomé</option>
                                        <option value="bolivar_puerto_ordaz" {{ old('sede') === 'bolivar_puerto_ordaz' ? 'selected' : '' }}>Núcleo Bolívar — Puerto Ordaz</option>
                                    </select>
                                </div>

                                <div class="form-grid-2">
                                    <div class="form-group">
                                        <label class="form-label" for="reg_estado">Estado de Residencia *</label>
                                        <select id="reg_estado" name="estado" class="form-select" required>
                                            <option value="distrito_capital" {{ old('estado', 'distrito_capital') === 'distrito_capital' ? 'selected' : '' }}>Distrito Capital</option>
                                            <option value="miranda" {{ old('estado') === 'miranda' ? 'selected' : '' }}>Miranda</option>
                                            <option value="la_guaira" {{ old('estado') === 'la_guaira' ? 'selected' : '' }}>La Guaira</option>
                                            <option value="aragua" {{ old('estado') === 'aragua' ? 'selected' : '' }}>Aragua</option>
                                            <option value="carabobo" {{ old('estado') === 'carabobo' ? 'selected' : '' }}>Carabobo</option>
                                            <option value="zulia" {{ old('estado') === 'zulia' ? 'selected' : '' }}>Zulia</option>
                                            <option value="lara" {{ old('estado') === 'lara' ? 'selected' : '' }}>Lara</option>
                                            <option value="otro" {{ old('estado') === 'otro' ? 'selected' : '' }}>Otro Estado de Venezuela</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="reg_municipio">Municipio / Parroquia *</label>
                                        <input
                                            type="text"
                                            id="reg_municipio"
                                            name="municipio"
                                            value="{{ old('municipio') }}"
                                            class="form-input"
                                            placeholder="Ej. Municipio Baruta, Parroquia Minas"
                                            required
                                        />
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="reg_direccion">Dirección de Habitación Completa *</label>
                                    <textarea
                                        id="reg_direccion"
                                        name="direccion"
                                        rows="2"
                                        class="form-textarea"
                                        placeholder="Av., calle, edificio o casa, punto de referencia exacto"
                                        required
                                    >{{ old('direccion') }}</textarea>
                                </div>
                            </div>

                            {{-- ── Botones de Navegación ───────────────────────── --}}
                            <div class="step-actions">
                                <button
                                    type="button"
                                    id="btnPrevStep"
                                    class="btn-step-prev hidden"
                                    onclick="navigateStep(-1)"
                                >
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                                    <span>Anterior</span>
                                </button>

                                <button
                                    type="button"
                                    id="btnNextStep"
                                    class="btn-step-next"
                                    onclick="navigateStep(1)"
                                >
                                    <span>Continuar</span>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                                </button>

                                <button
                                    type="submit"
                                    id="btnSubmitRegistration"
                                    class="btn-step-submit hidden"
                                >
                                    <span>Completar Registro</span>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                </button>
                            </div>

                        </form>
                    </div>

                    <div class="terminal-footer">
                        <div class="terminal-cross-link">
                            <span class="terminal-cross-text">¿Ya posees cuenta de usuario o eres estudiante regular?</span>
                            <a href="{{ route('login') }}" class="terminal-cross-action">Iniciar Sesión</a>
                        </div>

                        <div class="terminal-legal-row">
                            <span>Universidad Nacional Experimental Politécnica de la Fuerza Armada Nacional Bolivariana</span>
                            <span class="terminal-legal-mono">UNEFA • VENEZUELA</span>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </div>
@endsection

@section('footer')
@endsection