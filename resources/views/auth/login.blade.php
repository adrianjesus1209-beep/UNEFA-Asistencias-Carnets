@extends('layouts.public')

@section('title', 'Acceso Institucional — Portal Oficial UNEFA')
@section('body-class', 'login-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/common.css') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/login.js') }}" defer></script>
@endpush

@section('header')
    <!-- Header Superior Institucional -->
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
    <!-- Contenedor Principal Simétrico -->
    <main class="login-main">
        <div class="login-card">
            <div class="login-grid">
                
                <!-- PANEL IZQUIERDO: Identidad Institucional UNEFA -->
                <div class="login-panel-left">
                    <div class="panel-left-decor"></div>

                    <!-- Jerarquía Institucional -->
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
                                Sistema Integrado de Asistencias y Carnetización Digital
                            </h1>
                            <p class="panel-left-desc">
                                Plataforma telemática centralizada para validación biométrica, acreditación QR institucional y control de presencialidad en tiempo real.
                            </p>
                        </div>

                        <!-- Tira Fotográfica del Campus (Local WebP) -->
                        <div class="campus-photo-strip">
                            <img src="{{ asset('img/sede-central.webp') }}" alt="Sede Central de la UNEFA">
                            <div class="campus-photo-overlay">
                                <div class="campus-photo-tag">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/></svg>
                                    <span>Acreditación Rápida • Torniquetes &amp; Aulas</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Metadatos del Sistema -->
                    <div class="panel-left-footer">
                        <div class="panel-left-meta-row">
                            <span class="panel-left-meta-label">Módulo de Autenticación</span>
                            <span class="panel-left-meta-version">SIA-UNEFA V2.4.0</span>
                        </div>
                        <p class="panel-left-legal-text">
                            Acceso telemático institucional. El uso del sistema está sujeto a las normativas y reglamentos vigentes de la UNEFA.
                        </p>
                    </div>
                </div>

                <!-- PANEL DERECHO: Terminal de Autenticación -->
                <div class="login-panel-right">
                    <div>
                        <!-- Estado del Terminal -->
                        <div class="terminal-header">
                            <span class="terminal-indicator-dot"></span>
                            <span class="terminal-title">Terminal Seguro de Acceso</span>
                        </div>

                        <!-- Selector de Rol / Modalidad -->
                        <div class="role-selector-wrap">
                            <label class="role-selector-label" id="roleLabel">
                                Modalidad de Autenticación
                            </label>
                            <div class="role-selector-nav" id="roleSelector" role="tablist">
                                <button 
                                    type="button" 
                                    id="tabStudent" 
                                    class="role-tab-btn active"
                                    onclick="switchRole('student')"
                                >
                                    Estudiantes
                                </button>
                                <button 
                                    type="button" 
                                    id="tabAdmin" 
                                    class="role-tab-btn"
                                    onclick="switchRole('admin')"
                                >
                                    Personal
                                </button>
                            </div>
                        </div>

                        <!-- Formulario de Acceso -->
                        <form 
                            class="login-form" 
                            id="loginForm" 
                            method="POST" 
                            action="{{ route('login.post') }}" 
                            onsubmit="return handleLogin(event);" 
                            novalidate 
                            data-destino-estudiante="{{ route('dashboard', ['rol' => 'estudiante']) }}" 
                            data-destino-personal="{{ route('dashboard', ['rol' => 'profesor']) }}"
                        >
                            @csrf
                            <input type="hidden" id="loginIdentifierInput" name="login" value="{{ old('login') }}" />
                            
                            <!-- Input Cédula de Identidad -->
                            <div class="form-group">
                                <div class="form-label-row">
                                    <span id="identifierLabelText">Cédula de Identidad</span>
                                    <span class="form-label-hint" id="identifierHint">Estudiantes</span>
                                </div>
                                <div class="input-cedula-group">
                                    <select id="docType" name="nacionalidad" aria-label="Nacionalidad del documento">
                                        <option value="V" @selected(old('nacionalidad', 'V') === 'V')>V-</option>
                                        <option value="E" @selected(old('nacionalidad') === 'E')>E-</option>
                                    </select>
                                    <input 
                                        type="text" 
                                        id="cedulaInput" 
                                        name="cedula"
                                        value="{{ old('cedula') }}"
                                        inputmode="numeric" 
                                        maxlength="120" 
                                        placeholder="27450892" 
                                        required 
                                        autocomplete="username"
                                    />
                                </div>
                            </div>

                            <!-- Input Contraseña Institucional -->
                            <div class="form-group">
                                <div class="form-label-row">
                                    <label for="passwordInput">Contraseña Institucional</label>
                                    <a class="form-link-forgot" href="#" onclick="alert('Contacte al departamento de Telemática o Control de Estudios para restablecer su clave.'); return false;">
                                        ¿Olvidó su contraseña?
                                    </a>
                                </div>
                                <div class="input-password-group">
                                    <input 
                                        type="password" 
                                        id="passwordInput" 
                                        name="password"
                                        placeholder="••••••••••••" 
                                        required 
                                        autocomplete="current-password"
                                    />
                                    <button 
                                        type="button" 
                                        class="btn-toggle-pwd" 
                                        aria-label="Alternar visibilidad de contraseña" 
                                        onclick="togglePasswordVisibility()"
                                    >
                                        <svg class="icon-eye" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="icon-eye-off" style="display: none;" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Código de acceso exclusivo (solo Director / Super Admin) -->
                            <div class="form-group" id="directorCodeGroup" style="display: none;">
                                <div class="form-label-row">
                                    <label for="directorCodeInput">Código de acceso (Director / Super Admin)</label>
                                    <span class="form-label-hint">6 caracteres</span>
                                </div>
                                <div class="input-password-group">
                                    <input 
                                        type="text" 
                                        id="directorCodeInput" 
                                        name="director_code"
                                        value="{{ old('director_code') }}"
                                        maxlength="12"
                                        placeholder="Ej. AB12CD"
                                        style="text-transform: uppercase;"
                                        autocomplete="one-time-code"
                                    />
                                </div>
                            </div>

                            <!-- Alerta de validación dinámica -->
                            <div id="loginAlertBox" class="alert-box {{ $errors->any() ? '' : 'hidden' }}" role="alert">
                                @if ($errors->any())
                                    <strong>Error de autenticación:</strong> {{ $errors->first() }}
                                @endif
                            </div>

                            <!-- Botón de Envío -->
                            <div>
                                <button 
                                    type="submit" 
                                    id="submitBtn" 
                                    class="btn-submit-login"
                                >
                                    <span id="submitBtnText">Ingresar como Estudiante</span>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                                </button>
                            </div>

                        </form>

                        <!-- Accesos Rápidos de Evaluación por Rol -->
                        <div style="margin-top: 1.25rem; padding: 0.85rem; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem;">
                                <span style="font-size: 0.68rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: var(--unefa-navy);">
                                    Acceso Rápido de Evaluación
                                </span>
                                <span style="font-size: 0.65rem; color: #64748b; font-weight: 600;">Dashboards</span>
                            </div>
                            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.4rem;">
                                <a href="{{ route('dashboard', ['rol' => 'estudiante']) }}" style="display: flex; align-items: center; justify-content: center; gap: 0.35rem; padding: 0.45rem 0.5rem; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 0.72rem; font-weight: 700; color: var(--unefa-blue); text-decoration: none;">
                                    <span>Estudiante</span>
                                </a>
                                <a href="{{ route('dashboard', ['rol' => 'profesor']) }}" style="display: flex; align-items: center; justify-content: center; gap: 0.35rem; padding: 0.45rem 0.5rem; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 0.72rem; font-weight: 700; color: #0d9488; text-decoration: none;">
                                    <span>Profesor</span>
                                </a>
                                <a href="{{ route('dashboard', ['rol' => 'coordinador']) }}" style="display: flex; align-items: center; justify-content: center; gap: 0.35rem; padding: 0.45rem 0.5rem; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 0.72rem; font-weight: 700; color: #b45309; text-decoration: none;">
                                    <span>Coordinador</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Pie del Terminal: Enlace a Registro y Regulador -->
                    <div class="terminal-footer">
                        <div class="terminal-cross-link" id="registerPromptRow">
                            <span class="terminal-cross-text">¿No posees cuenta de estudiante?</span>
                            <a href="{{ route('registro') }}" class="terminal-cross-action">Registrarse aquí</a>
                        </div>

                        <div class="terminal-legal-row">
                            <span>Universidad Nacional Experimental Politécnica de la Fuerza Armada Nacional Bolivariana</span>
                            <span class="terminal-legal-mono">UNEFA • VENEZUELA</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>
@endsection

@section('footer')
    {{-- En la vista de login se preserva la estetica limpia de la terminal de acceso sin footer publico expandido --}}
@endsection
