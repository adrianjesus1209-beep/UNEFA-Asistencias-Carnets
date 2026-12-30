<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>@yield('title', 'Panel Principal — UNEFA')</title>
    <meta name="description" content="@yield('descripcion', 'Portal institucional de la Universidad Nacional Experimental Politécnica de la Fuerza Armada Nacional Bolivariana.')" />
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logos/logo_unefa.png') }}" />
    <link rel="stylesheet" href="{{ asset('css/app.css') }}" />
    @stack('styles')
</head>
@php
    $rolMeta = $rolMeta ?? [];
    $usuario = $usuario ?? [];

    // ── Datos para el selector de rol ──
    $availableRoles = session('available_roles', []);
    $activeRoleName = session('active_role', null);

    // Si no hay roles en sesión, cargarlos del usuario autenticado
    if (empty($availableRoles) && auth()->check()) {
        $availableRoles = auth()->user()->roles()
            ->wherePivot('is_active', 1)
            ->pluck('role_name')
            ->map(fn ($r) => (string) $r)
            ->all();
        session(['available_roles' => $availableRoles]);
    }

    // Si no hay rol activo en sesión, usar el principal
    if ($activeRoleName === null && auth()->check()) {
        $activeRoleName = auth()->user()->primaryActiveRoleName();
        session(['active_role' => $activeRoleName]);
    }

    // Fallback al rolMeta si todo falla
    if (empty($availableRoles) && !empty($rolMeta['tituloRol'])) {
        $availableRoles = [$rolMeta['tituloRol']];
    }
    if ($activeRoleName === null && !empty($rolMeta['tituloRol'])) {
        $activeRoleName = $rolMeta['tituloRol'];
    }

    // ── Resolver career_id si el rol activo es de coordinador ──
    // (Para que la web pase career_id al CoordinatorController igual que la app móvil)
    if (auth()->check() && $activeRoleName && !session('career_id')) {
        $normRole = strtolower(trim((string) $activeRoleName));
        if (in_array($normRole, ['academic coordinator', 'coordinator', 'coordinador'], true)) {
            $cid = null;
            try {
                $cid = \App\Models\Career::where('coordinator_id', auth()->id())->value('id');
            } catch (\Throwable $e) {
                $cid = null;
            }
            if (!$cid && \Illuminate\Support\Facades\Schema::hasTable('career_coordinator')) {
                try {
                    $col = \Illuminate\Support\Facades\Schema::hasColumn('career_coordinator', 'coordinator_id')
                        ? 'coordinator_id'
                        : 'user_id';
                    $cid = \Illuminate\Support\Facades\DB::table('career_coordinator')
                        ->where($col, auth()->id())
                        ->value('career_id');
                } catch (\Throwable $e) {
                    $cid = null;
                }
            }
            if ($cid) {
                session(['career_id' => (int) $cid]);
            }
        }
    }

    // ── Período académico activo desde la BD ──
    $activePeriodName = null;
    $activePeriodStart = null;
    $activePeriodEnd = null;

    if (auth()->check()) {
        try {
            $activePeriodRow = \Illuminate\Support\Facades\DB::table('academic_period')
                ->whereRaw("LOWER(COALESCE(status, '')) = 'active'")
                ->orderByDesc('id')
                ->first();

            if ($activePeriodRow) {
                $activePeriodName  = $activePeriodRow->period_name ?? null;
                $activePeriodStart = $activePeriodRow->start_date ?? null;
                $activePeriodEnd   = $activePeriodRow->end_date ?? null;
            }
        } catch (\Throwable $e) {
            $activePeriodName = null;
        }
    }

    $periodLabel = $activePeriodName ?: 'Sin período activo';

    $periodTooltip = 'Sin período activo';
    if ($activePeriodName) {
        $periodTooltip = 'Período: ' . $activePeriodName;
        if ($activePeriodStart) {
            try {
                $periodTooltip .= ' · Inicio: ' . \Illuminate\Support\Carbon::parse($activePeriodStart)->format('d/m/Y');
            } catch (\Throwable) {
                $periodTooltip .= ' · Inicio: ' . $activePeriodStart;
            }
        }
        if ($activePeriodEnd) {
            try {
                $periodTooltip .= ' · Fin: ' . \Illuminate\Support\Carbon::parse($activePeriodEnd)->format('d/m/Y');
            } catch (\Throwable) {
                $periodTooltip .= ' · Fin: ' . $activePeriodEnd;
            }
        }
    }

    // Mapeo de nombre de rol a etiqueta visible
    $roleLabels = [
        'Student'              => 'Estudiante',
        'Teacher'              => 'Docente',
        'Academic Coordinator' => 'Coordinador',
        'Director'             => 'Director',
        'Super Administrator'  => 'Super Administrador',
    ];

    $roleDashboardRoutes = [
        'Student'              => 'dashboard.estudiante',
        'Teacher'              => 'dashboard.profesor',
        'Academic Coordinator' => 'dashboard.coordinador',
        'Director'             => 'dashboard.director',
        'Super Administrator'  => 'dashboard.director',
    ];

    $logoFallback = "data:image/svg+xml;utf8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='30' fill='%23002855' stroke='%23f2b807' stroke-width='3'/%3E%3Cpath d='M32 10 L48 18 V34 C48 44 41 51 32 55 C23 51 16 44 16 34 V18 Z' fill='%2306152a' stroke='%23f2b807' stroke-width='2'/%3E%3Ctext x='32' y='37' text-anchor='middle' font-family='sans-serif' font-size='11' font-weight='900' fill='%23f2b807'%3EUNEFA%3C/text%3E%3C/svg%3E";
    $avatarDefaultSvg = "data:image/svg+xml;utf8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 180 240'%3E%3Crect width='180' height='240' fill='%23e9eef6'/%3E%3Ccircle cx='90' cy='86' r='36' fill='%230b2545'/%3E%3Cpath d='M28 240 C34 176 58 148 90 148 C122 148 146 176 152 240 Z' fill='%23002855'/%3E%3Cpath d='M74 149 L90 184 L106 149 Z' fill='%23ffffff'/%3E%3Cpath d='M86 160 L90 198 L94 160 Z' fill='%23f2b807'/%3E%3C/svg%3E";
    $avatarSvg = $usuario['avatarSvg'] ?? $avatarDefaultSvg;
@endphp
<body class="unefa-portal min-h-screen flex flex-col bg-bg-page text-text-primary font-sans" data-login-url="{{ route('login') }}">

    <a href="#contenido-principal"
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[200] focus:bg-unefa-gold focus:text-unefa-navy focus:font-extrabold focus:px-4 focus:py-2 focus:rounded-md focus:shadow-lg">
        Ir al contenido principal
    </a>

    <header class="sticky top-0 z-50 w-full bg-unefa-navy text-white border-b-2 border-unefa-gold">
        <div class="h-16 px-4 lg:px-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button
                    type="button"
                    id="mobileSidebarToggle"
                    class="inline-flex lg:hidden items-center justify-center w-11 h-11 rounded-md bg-unefa-navy-soft border border-white/15 text-white cursor-pointer"
                    aria-label="Abrir menú lateral"
                    aria-expanded="false"
                    aria-controls="dashboardSidebar"
                >
                    @include('partials.icon', ['name' => 'menu', 'clase' => 'w-[22px] h-[22px]'])
                </button>

                <a href="{{ url('/dashboard') }}" class="flex items-center gap-3 no-underline shrink-0">
                    <div class="w-9.5 h-9.5 rounded-full border-2 border-unefa-gold bg-white p-0.5 flex items-center justify-center shrink-0">
                        <img
                            src="{{ asset('img/unefa-logo.webp') }}"
                            onerror="this.onerror=null;this.src='{{ $logoFallback }}'"
                            alt="Escudo UNEFA"
                            width="38"
                            height="38"
                            class="w-full h-full object-contain rounded-full"
                        />
                    </div>
                    <div class="flex flex-col leading-tight">
                        <span class="text-[0.95rem] sm:text-[1.02rem] font-black tracking-[0.06em] text-white uppercase">
                            {{ $rolMeta['marcaHeader'] ?? 'UNEFA' }}
                        </span>
                        <span class="hidden sm:block text-[0.68rem] font-semibold tracking-[0.04em] text-[#b0c6ff]">
                            {{ $rolMeta['subtituloHeader'] ?? 'Vicerrectorado Académico · Control de Estudios' }}
                        </span>
                    </div>
                </a>

                <span
                    class="hidden md:inline-flex items-center px-2.5 py-1 rounded bg-unefa-gold text-unefa-navy font-extrabold text-[0.72rem] tracking-[0.04em] uppercase shrink-0"
                    title="{{ $periodTooltip }}"
                >
                    Período {{ $periodLabel }}
                </span>
            </div>

            <div class="flex items-center gap-2.5 sm:gap-3.5 shrink-0">
                <div
                    class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-unefa-navy-soft border border-white/15 text-[0.78rem] font-mono font-bold text-[#d8e3fb]"
                    title="Cierre automático tras 10 minutos de inactividad (RF-05)"
                >
                    @include('partials.icon', ['name' => 'clock', 'clase' => 'w-3.5 h-3.5'])
                    <span>Sesión: <span data-inactivity-timer>10:00</span></span>
                </div>

                @if(count($availableRoles) > 1)
                    <div class="relative">
                        <button
                            type="button"
                            id="roleSwitcherToggle"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded border-[1.5px] text-[0.72rem] tracking-[0.06em] uppercase font-extrabold cursor-pointer {{ $rolMeta['insigniaClase'] ?? 'border-unefa-gold bg-unefa-navy-soft text-unefa-gold' }} hover:brightness-110 transition"
                            aria-haspopup="true"
                            aria-expanded="false"
                            aria-controls="roleSwitcherMenu"
                            title="Cambiar rol activo"
                        >
                            <span>{{ $rolMeta['insigniaRol'] ?? ('ROL: ' . strtoupper($activeRoleName ?? 'USUARIO')) }}</span>
                            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="6 9 12 15 18 9"/>
                            </svg>
                        </button>

                        <div
                            id="roleSwitcherMenu"
                            class="hidden absolute right-0 mt-2 w-56 bg-white text-text-primary border-2 border-border-primary rounded-xl shadow-xl z-50 overflow-hidden"
                            role="menu"
                            aria-label="Seleccionar rol activo"
                        >
                            <div class="px-4 py-2.5 bg-bg-secondary border-b border-border-primary">
                                <p class="text-[10px] font-extrabold uppercase tracking-wider text-unefa-blue">
                                    Cambiar rol activo
                                </p>
                                <p class="text-[11px] font-semibold text-text-muted mt-0.5">
                                    Tienes {{ count($availableRoles) }} roles asignados
                                </p>
                            </div>
                            <ul class="list-none p-0 m-0">
                                @foreach($availableRoles as $roleOption)
                                    @php
                                        $isCurrent = ($roleOption === $activeRoleName);
                                        $label = $roleLabels[$roleOption] ?? $roleOption;
                                    @endphp
                                    <li>
                                        @if($isCurrent)
                                            <span class="flex items-center justify-between px-4 py-2.5 bg-unefa-gold/15 text-unefa-navy font-extrabold text-xs">
                                                <span>{{ $label }}</span>
                                                <span class="text-[9px] font-black uppercase tracking-wider text-unefa-blue">Actual</span>
                                            </span>
                                        @else
                                            <form method="POST" action="{{ url('/dashboard/switch-role') }}" class="block">
                                                @csrf
                                                <input type="hidden" name="role" value="{{ $roleOption }}">
                                                <button
                                                    type="submit"
                                                    class="w-full text-left px-4 py-2.5 hover:bg-bg-secondary text-unefa-navy font-bold text-xs flex items-center justify-between transition-colors cursor-pointer bg-transparent border-0"
                                                >
                                                    <span>{{ $label }}</span>
                                                    <span class="text-[10px] font-mono text-text-muted">→</span>
                                                </button>
                                            </form>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @else
                    <span class="inline-flex items-center px-2.5 py-1 rounded border-[1.5px] text-[0.72rem] tracking-[0.06em] uppercase {{ $rolMeta['insigniaClase'] ?? 'border-unefa-gold bg-unefa-navy-soft text-unefa-gold font-extrabold' }}">
                        {{ $rolMeta['insigniaRol'] ?? 'ROL: ESTUDIANTE' }}
                    </span>
                @endif

                <div class="hidden xl:flex items-center gap-2.5 pl-2 border-l border-white/15">
                    <img
                        src="{{ $avatarSvg }}"
                        alt="Avatar {{ $usuario['nombreHeader'] ?? 'Usuario' }}"
                        width="32"
                        height="32"
                        class="w-8 h-8 rounded-full object-cover border border-unefa-gold bg-white"
                    />
                    <div class="flex flex-col leading-tight">
                        <span class="text-[0.82rem] font-bold text-white">{{ $usuario['nombreHeader'] ?? 'Usuario' }}</span>
                        <span class="text-[0.7rem] font-mono text-[#b0c6ff]">{{ $usuario['cedula'] ?? '' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="flex-1 flex relative">
        <div id="sidebarBackdrop" class="hidden fixed inset-0 z-30 bg-unefa-navy/60 lg:hidden" aria-hidden="true"></div>

        @yield('sidebar')

        <main id="contenido-principal" tabindex="-1" class="flex-1 min-w-0 p-5 sm:p-6 lg:p-8">
            <div class="max-w-[1280px] mx-auto flex flex-col gap-6">
                @yield('breadcrumbs')
                @yield('content')
            </div>
        </main>
    </div>

    <dialog
        id="logoutDialog"
        closedby="any"
        aria-labelledby="logoutDialogTitle"
        class="m-auto w-[min(92vw,26rem)] rounded-xl border-2 border-border-primary bg-white p-6 text-text-primary shadow-2xl"
    >
        <h1 id="logoutDialogTitle" class="text-lg font-extrabold text-unefa-navy">{{ $rolMeta['tituloLogout'] ?? '¿Cerrar sesión institucional?' }}</h1>
        <p class="mt-2 text-sm text-text-muted leading-relaxed">
            {{ $rolMeta['mensajeLogout'] ?? 'Se revocará su token activo en Redis y se desconectará la sesión en tiempo real del portal UNEFA.' }}
        </p>
        <div class="mt-6 flex justify-end gap-3">
            <button
                type="button"
                id="cancelLogoutBtn"
                autofocus
                class="min-h-[2.75rem] px-4 py-2 rounded-lg bg-white border-[1.5px] border-border-primary text-unefa-navy text-sm font-bold cursor-pointer hover:bg-bg-secondary"
            >
                Cancelar
            </button>
            <button
                type="button"
                id="confirmLogoutBtn"
                class="min-h-[2.75rem] px-4 py-2 rounded-lg bg-unefa-red text-white text-sm font-bold cursor-pointer hover:opacity-95"
            >
                Cerrar Sesión
            </button>
        </div>
    </dialog>

    <dialog
        id="sessionExpiredDialog"
        aria-labelledby="sessionExpiredTitle"
        class="m-auto w-[min(92vw,28rem)] rounded-xl border-2 border-unefa-red bg-white p-6 text-text-primary shadow-2xl"
    >
        <span class="inline-block px-2.5 py-0.5 rounded bg-[#ffdad6] text-[#93000a] text-xs font-extrabold uppercase tracking-wider mb-2">
            SESION_EXPIRADA_INACTIVIDAD
        </span>
        <h1 id="sessionExpiredTitle" class="text-lg font-extrabold text-unefa-navy">Sesión cerrada por seguridad</h1>
        <p class="mt-2 text-sm text-text-muted leading-relaxed">
            {{ $rolMeta['mensajeExpirada'] ?? 'Tu sesión se cerró automáticamente tras 10 minutos de inactividad (RF-05). Inicia sesión nuevamente para continuar.' }}
        </p>
        <div class="mt-6 flex justify-end">
            <button
                type="button"
                id="confirmExpiredBtn"
                class="min-h-[2.75rem] px-5 py-2 rounded-lg bg-unefa-navy-soft text-white text-sm font-bold cursor-pointer hover:bg-unefa-blue"
            >
                Ir al Inicio de Sesión
            </button>
        </div>
    </dialog>

    <script src="{{ asset('js/dashboard.js') }}" defer></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var toggle = document.getElementById('roleSwitcherToggle');
            var menu = document.getElementById('roleSwitcherMenu');
            if (!toggle || !menu) return;

            toggle.addEventListener('click', function (e) {
                e.stopPropagation();
                var isHidden = menu.classList.contains('hidden');
                menu.classList.toggle('hidden');
                toggle.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
            });

            document.addEventListener('click', function (e) {
                if (!menu.contains(e.target) && e.target !== toggle) {
                    menu.classList.add('hidden');
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    menu.classList.add('hidden');
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        });
    </script>

    <script>
        (function () {
            'use strict';

            var INACTIVITY_MS = 10 * 60 * 1000;

            var timerEl = document.querySelector('[data-inactivity-timer]');
            var expiredDialog = document.getElementById('sessionExpiredDialog');
            var confirmExpiredBtn = document.getElementById('confirmExpiredBtn');
            var logoutForm = null;
            var logoutUrl = @json(route('logout'));
            var csrfToken = @json(csrf_token());
            var loginUrl = @json(route('login'));

            var lastActivityAt = Date.now();
            var alreadyLoggedOut = false;
            var tickInterval = null;

            function formatTime(ms) {
                var totalSec = Math.max(0, Math.floor(ms / 1000));
                var min = Math.floor(totalSec / 60);
                var sec = totalSec % 60;
                return String(min).padStart(2, '0') + ':' + String(sec).padStart(2, '0');
            }

            function resetActivity() {
                if (alreadyLoggedOut) return;
                lastActivityAt = Date.now();
            }

            ['mousemove', 'keydown', 'click', 'scroll', 'touchstart', 'focus'].forEach(function (evt) {
                document.addEventListener(evt, resetActivity, { passive: true });
            });

            function ensureLogoutForm() {
                if (logoutForm) return logoutForm;

                logoutForm = document.createElement('form');
                logoutForm.id = 'autoLogoutForm';
                logoutForm.method = 'POST';
                logoutForm.action = logoutUrl;
                logoutForm.style.display = 'none';

                var csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = csrfToken;
                logoutForm.appendChild(csrfInput);

                document.body.appendChild(logoutForm);
                return logoutForm;
            }

            function performLogout() {
                if (alreadyLoggedOut) return;
                alreadyLoggedOut = true;

                try {
                    var form = ensureLogoutForm();
                    form.submit();

                    setTimeout(function () {
                        window.location.replace(loginUrl);
                    }, 400);
                } catch (e) {
                    window.location.replace(loginUrl);
                }
            }

            function showExpiredDialogAndLogout() {
                if (expiredDialog) {
                    try {
                        if (typeof expiredDialog.showModal === 'function') {
                            expiredDialog.showModal();
                        } else {
                            expiredDialog.setAttribute('open', 'open');
                        }
                    } catch (e) {
                        performLogout();
                        return;
                    }
                }

                setTimeout(performLogout, 1500);
            }

            function tick() {
                var elapsed = Date.now() - lastActivityAt;
                var remaining = INACTIVITY_MS - elapsed;

                if (timerEl) {
                    timerEl.textContent = formatTime(remaining);
                }

                if (remaining <= 0) {
                    clearInterval(tickInterval);
                    showExpiredDialogAndLogout();
                }
            }

            tickInterval = setInterval(tick, 1000);
            tick();

            if (confirmExpiredBtn) {
                confirmExpiredBtn.addEventListener('click', function () {
                    performLogout();
                });
            }

            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) {
                    tick();
                }
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>