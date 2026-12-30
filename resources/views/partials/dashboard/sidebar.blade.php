@php
    $menu = $menu ?? [];
    $seccionActiva = $seccionActiva ?? 'inicio';
    $rol = $rol ?? null;
    $usuario = $usuario ?? [];
    $canalBadge = $canalBadge ?? 'v2.0';
    $subtituloMovil = $usuario['subtituloMovil'] ?? (($usuario['cedula'] ?? '') . ' · Periodo activo');
@endphp
<aside
    id="dashboardSidebar"
    aria-label="Menú principal del portal"
    class="fixed lg:sticky top-16 left-0 z-40 w-64 h-[calc(100vh-4rem)] bg-unefa-navy text-white border-r border-white/12 flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-transform duration-200 shrink-0"
>
    <div class="py-5 overflow-y-auto">
        <div class="px-4 pb-3 mb-2 border-b border-white/10 lg:hidden">
            <p class="text-sm font-extrabold text-white">{{ $usuario['nombreMovil'] ?? ($usuario['nombreCompleto'] ?? 'Usuario UNEFA') }}</p>
            <p class="text-xs font-mono text-unefa-gold">{{ $subtituloMovil }}</p>
        </div>

        <div class="px-4 mb-2 flex items-center justify-between gap-2">
            <p class="text-[0.68rem] font-extrabold uppercase tracking-[0.12em] text-[#b0c6ff]/70">
                {{ $tituloMenu ?? 'Navegación Académica' }}
            </p>
            <button
                type="button"
                id="sidebarCollapseBtn"
                class="hidden lg:inline-flex items-center gap-1 px-2 py-1 rounded bg-unefa-navy-soft border border-white/15 text-[0.68rem] font-bold text-[#d8e3fb] hover:text-white cursor-pointer"
                aria-label="Contraer menú lateral"
                title="Contraer menú lateral"
            >
                @include('partials.icon', ['name' => 'arrow-left', 'clase' => 'w-3.5 h-3.5'])
                <span>Contraer</span>
            </button>
        </div>

        <ul class="list-none p-0 m-0 flex flex-col gap-0.5">
            @if(!empty($rol) && !empty($menu))
                @foreach($menu as $item)
                    @php
                        $clavesActivas = $item['activos'] ?? [$item['clave']];
                        $esActual = in_array($seccionActiva, $clavesActivas, true);
                        $clave = $item['clave'];

                        switch ($rol) {
                            case 'estudiante':
                                $itemHref = $clave === 'inicio'
                                    ? route('dashboard.estudiante')
                                    : route('dashboard.estudiante.seccion', ['seccion' => $clave]);
                                break;

                            case 'profesor':
                                $itemHref = $clave === 'inicio'
                                    ? route('dashboard.profesor')
                                    : route('dashboard.profesor.seccion', ['seccion' => $clave]);
                                break;

                            case 'coordinador':
                                // career_id en sesión o desde BD
                                $careerId = session('career_id')
                                    ?? \App\Models\Career::where('coordinator_id', auth()->id())->value('id');
                                if (!$careerId && \Illuminate\Support\Facades\Schema::hasTable('career_coordinator')) {
                                    $col = \Illuminate\Support\Facades\Schema::hasColumn('career_coordinator', 'coordinator_id')
                                        ? 'coordinator_id'
                                        : 'user_id';
                                    $careerId = \Illuminate\Support\Facades\DB::table('career_coordinator')
                                        ->where($col, auth()->id())
                                        ->value('career_id');
                                }
                                $query = $careerId ? '?career_id=' . urlencode($careerId) : '';

                                $itemHref = $clave === 'inicio'
                                    ? route('dashboard.coordinador') . $query
                                    : route('dashboard.coordinador.seccion', ['seccion' => $clave]) . $query;
                                break;

                            case 'director':
                                $itemHref = $clave === 'inicio'
                                    ? route('dashboard.director')
                                    : route('dashboard.director.seccion', ['seccion' => $clave]);
                                break;

                            default:
                                $itemHref = route('dashboard', ['rol' => $rol, 'seccion' => $clave]);
                                break;
                        }
                    @endphp
                    <li>
                        <a
                            href="{{ $itemHref }}"
                            @if($esActual) aria-current="page" @endif
                            class="nav-item flex items-center gap-3 px-4 py-3 text-[0.9rem] no-underline {{ $esActual ? 'text-white font-bold' : 'text-[#d8e3fb] hover:bg-unefa-navy-soft/70 hover:text-white font-semibold' }}"
                        >
                            <span class="{{ $esActual ? 'text-unefa-gold' : 'text-[#b0c6ff]' }} shrink-0">
                                @include('partials.icon', ['name' => $item['icono'], 'clase' => 'w-[18px] h-[18px]'])
                            </span>
                            <span>{{ $item['etiqueta'] }}</span>
                        </a>
                    </li>
                @endforeach
            @else
                <li class="px-4 py-3 text-xs text-[#d8e3fb]">
                    <p class="font-semibold mb-2">Rol no reconocido o sesión expirada.</p>
                    <a href="{{ route('login') }}" class="inline-flex items-center px-3 py-1.5 rounded bg-unefa-gold text-unefa-navy font-extrabold no-underline">
                        Ir al inicio de sesión
                    </a>
                </li>
            @endif
        </ul>
    </div>

    <div class="p-4 border-t border-white/12">
        {{-- Form de logout real (POST + CSRF). Lo usa el diálogo de confirmación
             y también actúa como fallback si no hay diálogo o no hay JS. --}}
        <form id="sidebarLogoutForm" method="POST" action="{{ route('logout') }}" class="hidden">
            @csrf
        </form>

        <button
            type="button"
            data-open-logout
            class="w-full min-h-[2.75rem] px-4 py-2.5 rounded-md bg-transparent border border-white/20 text-[#d8e3fb] hover:bg-unefa-red/20 hover:border-unefa-red hover:text-white text-[0.86rem] font-bold flex items-center gap-2.5 cursor-pointer transition-colors"
        >
            @include('partials.icon', ['name' => 'log-out', 'clase' => 'w-[17px] h-[17px]'])
            <span>Cerrar Sesión</span>
        </button>
    </div>
</aside>