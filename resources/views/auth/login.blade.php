@extends('layouts.public')

@section('title', 'Acceso Institucional — Portal Oficial UNEFA')
@section('body-class', 'login-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/common.css') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <style>
        /* ═══════════════════════════════════════════════════════
           Modal del código del Director — estilos forzados
           ═══════════════════════════════════════════════════════ */
        #directorCodeModal {
            position: fixed !important;
            inset: 0 !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            z-index: 2147483647 !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 1rem !important;
            background-color: rgba(6, 21, 42, 0.65) !important;
            backdrop-filter: blur(2px) !important;
            margin: 0 !important;
        }
        #directorCodeModal.is-hidden {
            display: none !important;
        }
        #directorCodeModal .modal-card {
            width: 100%;
            max-width: 28rem;
            background: #ffffff;
            border: 2px solid #f2b807;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.45);
            font-family: inherit;
            animation: modalFadeIn 180ms ease-out;
        }
        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-8px) scale(0.98); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        #directorCodeModal .modal-header {
            background: #06152a;
            color: #ffffff;
            padding: 1rem 1.25rem;
            border-bottom: 2px solid #f2b807;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        #directorCodeModal .modal-header-icon {
            width: 40px;
            height: 40px;
            border-radius: 9999px;
            background: rgba(242, 184, 7, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        #directorCodeModal .modal-title {
            font-size: 0.875rem;
            font-weight: 800;
            color: #ffffff;
            margin: 0;
            line-height: 1.2;
        }
        #directorCodeModal .modal-subtitle {
            font-size: 0.6875rem;
            font-weight: 600;
            color: #b0c6ff;
            margin: 0;
            line-height: 1.2;
        }
        #directorCodeModal .modal-body {
            padding: 1.25rem;
        }
        #directorCodeModal .modal-description {
            font-size: 0.75rem;
            line-height: 1.6;
            color: #475569;
            margin: 0 0 1rem 0;
        }
        #directorCodeModal .modal-description strong {
            color: #06152a;
            font-weight: 800;
        }
        #directorCodeModal .modal-label {
            display: block;
            font-size: 0.75rem;
            font-weight: 800;
            color: #06152a;
            margin-bottom: 0.375rem;
        }
        #directorCodeModal .modal-input {
            width: 100%;
            height: 3rem;
            padding: 0 1rem;
            font-size: 1.125rem;
            font-weight: 800;
            font-family: ui-monospace, monospace;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            text-align: center;
            background: #f8fafc;
            border: 2px solid #cbd5e1;
            border-radius: 0.75rem;
            color: #06152a;
            outline: none;
            transition: border-color 140ms ease, box-shadow 140ms ease;
        }
        #directorCodeModal .modal-input:focus {
            border-color: #f2b807;
            box-shadow: 0 0 0 3px rgba(242, 184, 7, 0.25);
        }
        #directorCodeModal .modal-error {
            margin-top: 0.5rem;
            font-size: 0.6875rem;
            font-weight: 700;
            color: #dc2626;
            line-height: 1.4;
        }
        #directorCodeModal .modal-footer {
            padding: 0.875rem 1.25rem;
            background: #f1f5f9;
            border-top: 1px solid #cbd5e1;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.625rem;
        }
        #directorCodeModal .modal-btn-cancel {
            min-height: 2.5rem;
            padding: 0.5rem 1rem;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            color: #06152a;
            font-size: 0.75rem;
            font-weight: 700;
            cursor: pointer;
        }
        #directorCodeModal .modal-btn-cancel:hover {
            background: #f1f5f9;
        }
        #directorCodeModal .modal-btn-submit {
            min-height: 2.5rem;
            padding: 0.5rem 1.25rem;
            background: #f2b807;
            border: none;
            border-radius: 0.5rem;
            color: #06152a;
            font-size: 0.75rem;
            font-weight: 800;
            cursor: pointer;
        }
        #directorCodeModal .modal-btn-submit:hover {
            filter: brightness(1.05);
        }
    </style>
@endpush

@push('scripts')
    <script src="{{ asset('js/login.js') }}" defer></script>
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
    @php
        $loginError = $errors->first('login') ?? '';
        $needsDirectorCode = (old('director_code') !== null && old('director_code') !== '')
            || stripos($loginError, 'director') !== false;
    @endphp

    <main class="login-main">
        <div class="login-card">
            <div class="login-grid">

                <div class="login-panel-left">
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
                                Sistema Integrado de Asistencias y Carnetización Digital
                            </h1>
                            <p class="panel-left-desc">
                                Plataforma telemática centralizada para validación biométrica, acreditación QR institucional y control de presencialidad en tiempo real.
                            </p>
                        </div>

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

                <div class="login-panel-right">
                    <div>
                        <div class="terminal-header">
                            <span class="terminal-indicator-dot"></span>
                            <span class="terminal-title">Terminal Seguro de Acceso</span>
                        </div>

                        <form
                            class="login-form"
                            id="loginForm"
                            method="POST"
                            action="{{ route('login.post') }}"
                            novalidate
                        >
                            @csrf
                            <input type="hidden" id="loginIdentifierInput" name="login" value="{{ old('login') }}" />

                            <div class="form-group">
                                <div class="form-label-row">
                                    <span id="identifierLabelText">Cédula de Identidad</span>
                                    <span class="form-label-hint" id="identifierHint">Estudiantes / Personal</span>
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

                            <div class="form-group">
                                <div class="form-label-row">
                                    <label for="passwordInput">Contraseña Institucional</label>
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

                            <div id="loginAlertBox" class="alert-box {{ $errors->any() ? '' : 'hidden' }}" role="alert">
                                @if ($errors->any())
                                    <strong>Error de autenticación:</strong> {{ $errors->first() }}
                                @endif
                            </div>

                            <div>
                                <button
                                    type="submit"
                                    id="submitBtn"
                                    class="btn-submit-login"
                                >
                                    <span id="submitBtnText">Ingresar al Portal</span>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                                </button>
                            </div>

                        </form>

                        <div class="terminal-footer">
                            <div class="terminal-legal-row">
                                <span>Universidad Nacional Experimental Politécnica de la Fuerza Armada Nacional Bolivariana</span>
                                <span class="terminal-legal-mono">UNEFA • VENEZUELA</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>

    {{-- ═══════════════════════════════════════════════════════
         MODAL: Código de acceso del Director
         Se muestra solo si $needsDirectorCode === true
         ═══════════════════════════════════════════════════════ --}}
    <div
        id="directorCodeModal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="directorCodeModalTitle"
        class="{{ $needsDirectorCode ? '' : 'is-hidden' }}"
    >
        <div class="modal-card">
            <div class="modal-header">
                <div class="modal-header-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#f2b807" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                </div>
                <div>
                    <h2 id="directorCodeModalTitle" class="modal-title">Código de acceso exclusivo</h2>
                    <p class="modal-subtitle">Director / Super Administrador</p>
                </div>
            </div>

            <form id="directorCodeForm" method="POST" action="{{ route('login.post') }}" novalidate>
                @csrf
                <input type="hidden" id="modalLoginInput" name="login" value="{{ old('login') }}" />
                <input type="hidden" id="modalCedulaInput" name="cedula" value="{{ old('cedula') }}" />
                <input type="hidden" id="modalNacionalidadInput" name="nacionalidad" value="{{ old('nacionalidad', 'V') }}" />
                <input type="hidden" id="modalPasswordInput" name="password" value="" />
                <input type="hidden" name="remember" value="{{ old('remember') ? '1' : '0' }}" />

                <div class="modal-body">
                    <p class="modal-description">
                        Tu cuenta requiere el <strong>código de acceso exclusivo del Director</strong> (válido por 180 días) para completar el inicio de sesión.
                    </p>

                    <div>
                        <label for="directorCodeInput" class="modal-label">Código de acceso</label>
                        <input
                            type="text"
                            id="directorCodeInput"
                            name="director_code"
                            value="{{ old('director_code') }}"
                            maxlength="12"
                            placeholder="AB12CD"
                            required
                            autocomplete="one-time-code"
                            class="modal-input"
                        />
                        @if($loginError !== '' && stripos($loginError, 'director') !== false)
                            <p class="modal-error">{{ $loginError }}</p>
                        @endif
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" id="directorCodeCancelBtn" class="modal-btn-cancel">Cancelar</button>
                    <button type="submit" id="directorCodeSubmitBtn" class="modal-btn-submit">Validar código</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('footer')
    {{-- Login sin footer público --}}
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('directorCodeModal');
    var cancelBtn = document.getElementById('directorCodeCancelBtn');
    var codeInput = document.getElementById('directorCodeInput');
    var mainForm = document.getElementById('loginForm');
    var modalForm = document.getElementById('directorCodeForm');
    var mainPassword = document.getElementById('passwordInput');
    var mainCedula = document.getElementById('cedulaInput');
    var mainDocType = document.getElementById('docType');
    var mainLogin = document.getElementById('loginIdentifierInput');

    if (!modal || !mainForm || !modalForm) return;

    // ── Guardar password en sessionStorage antes de cada submit ──
    mainForm.addEventListener('submit', function () {
        if (mainPassword && mainPassword.value.trim() !== '') {
            try {
                sessionStorage.setItem('unefa_login_password', mainPassword.value);
                sessionStorage.setItem('unefa_login_cedula', mainCedula ? mainCedula.value : '');
                sessionStorage.setItem('unefa_login_nacionalidad', mainDocType ? mainDocType.value : 'V');
            } catch (e) { /* ignorar */ }
        }

        // Construir identifier
        if (mainCedula && mainLogin) {
            var rawIdentifier = (mainCedula.value || '').trim();
            var nationality = mainDocType ? mainDocType.value : 'V';
            var isNumericOnly = /^[0-9]+$/.test(rawIdentifier);
            if (rawIdentifier !== '') {
                mainLogin.value = isNumericOnly ? (nationality + rawIdentifier) : rawIdentifier;
            }
        }
    });

    // ── ¿La modal debe mostrarse al cargar? ─────────────────────
    var isModalVisible = !modal.classList.contains('is-hidden');

    if (isModalVisible) {
        // Recuperar password del sessionStorage y rellenar el form principal
        try {
            var savedPwd = sessionStorage.getItem('unefa_login_password');
            var savedCed = sessionStorage.getItem('unefa_login_cedula');
            var savedNat = sessionStorage.getItem('unefa_login_nacionalidad');

            if (savedPwd && mainPassword && mainPassword.value === '') {
                mainPassword.value = savedPwd;
            }
            if (savedCed && mainCedula && mainCedula.value === '') {
                mainCedula.value = savedCed;
            }
            if (savedNat && mainDocType && mainDocType.value === '') {
                mainDocType.value = savedNat;
            }
        } catch (e) { /* ignorar */ }

        if (codeInput) {
            setTimeout(function () { codeInput.focus(); }, 200);
        }
    }

    // ── Cancelar: cierra la modal ───────────────────────────────
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
            modal.classList.add('is-hidden');
            if (codeInput) codeInput.value = '';
        });
    }

    // ── Al enviar la modal: copiar campos del form principal ───
    modalForm.addEventListener('submit', function (e) {
        var modalPassword = document.getElementById('modalPasswordInput');
        var modalCedula = document.getElementById('modalCedulaInput');
        var modalNacionalidad = document.getElementById('modalNacionalidadInput');
        var modalLogin = document.getElementById('modalLoginInput');

        // Recuperar password: primero del input principal, si está vacío del sessionStorage
        var pwdValue = mainPassword ? mainPassword.value : '';
        if (pwdValue.trim() === '') {
            try {
                pwdValue = sessionStorage.getItem('unefa_login_password') || '';
            } catch (err) { pwdValue = ''; }
        }

        if (modalPassword) {
            modalPassword.value = pwdValue;
        }

        // Sincronizar cédula y nacionalidad
        if (modalCedula && mainCedula) {
            modalCedula.value = mainCedula.value || (function () {
                try { return sessionStorage.getItem('unefa_login_cedula') || ''; }
                catch (err) { return ''; }
            })();
        }
        if (modalNacionalidad && mainDocType) {
            modalNacionalidad.value = mainDocType.value || 'V';
        }

        // Sincronizar login (identifier)
        if (modalLogin) {
            var rawId = modalCedula ? modalCedula.value.trim() : '';
            var nat = modalNacionalidad ? modalNacionalidad.value : 'V';
            var isNum = /^[0-9]+$/.test(rawId);
            if (rawId !== '') {
                modalLogin.value = isNum ? (nat + rawId) : rawId;
            } else if (mainLogin) {
                modalLogin.value = mainLogin.value;
            }
        }

        // Validar password
        if (!pwdValue || pwdValue.trim() === '') {
            e.preventDefault();
            if (mainPassword) {
                mainPassword.focus();
                mainPassword.style.borderColor = '#dc2626';
                setTimeout(function () { mainPassword.style.borderColor = ''; }, 2000);
            }
            alert('Debes ingresar tu contraseña en el formulario principal antes de validar el código.');
            return;
        }

        // Validar código no vacío
        if (codeInput && codeInput.value.trim() === '') {
            e.preventDefault();
            codeInput.focus();
            codeInput.style.borderColor = '#dc2626';
            setTimeout(function () { codeInput.style.borderColor = ''; }, 2000);
        }
    });

    // ── Cerrar modal con ESC ───────────────────────────────────
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('is-hidden')) {
            modal.classList.add('is-hidden');
        }
    });

    // ── Click fuera del card: cerrar modal ─────────────────────
    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            modal.classList.add('is-hidden');
        }
    });
});
</script>
@endpush