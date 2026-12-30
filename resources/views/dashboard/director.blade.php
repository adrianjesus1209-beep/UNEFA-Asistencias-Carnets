@extends('layouts.dashboard')

@php
    $director = $director ?? [
        'nombre'       => '',
        'cedula'       => '',
        'departamento' => '',
        'subtitulo'    => '',
        'matricula'    => '',
    ];
    $periodo = $periodo ?? [
        'id'     => null,
        'nombre' => '',
    ];
    $metricas = $metricas ?? [
        'matricula_total'    => 0,
        'personal_activo'    => 0,
        'asistencia_general' => '0.0%',
        'lecturas_qr'        => 0,
    ];
    $carreras = $carreras ?? collect();
    $coordinadores = $coordinadores ?? collect();

    // Sección actual desde la ruta: /dashboard/director/{seccion}
    $seccionActual = request()->route('seccion', 'inicio');
    if (!in_array($seccionActual, ['inicio', 'cuentas', 'carnet'], true)) {
        $seccionActual = 'inicio';
    }

    $rol = 'director';

    $rolMeta = [
        'marcaHeader' => 'UNEFA · DIRECCIÓN',
        'subtituloHeader' => 'Rectorado / Dirección Institucional',
        'insigniaRol' => 'ROL: DIRECTOR',
        'insigniaClase' => 'border-unefa-gold bg-unefa-gold text-unefa-navy font-black',
        'tituloNotificaciones' => 'Notificaciones de Dirección',
        'tituloLogout' => '¿Cerrar sesión de Director?',
        'mensajeLogout' => 'Se cerrará su sesión en el portal UNEFA.',
        'mensajeExpirada' => 'Tu sesión se cerró automáticamente tras 10 minutos de inactividad.',
    ];

    $usuario = [
        'nombreHeader' => $director['nombre'] ?: 'Director',
        'nombreCompleto' => $director['nombre'] ?: 'Director',
        'nombreMovil' => $director['nombre'] ?: 'Director',
        'cedula' => $director['cedula'] ?? '',
        'subtituloMovil' => ($director['cedula'] ?? '') . ' · Dirección',
    ];

    $notificaciones = [
        ['titulo' => 'Panel de Dirección', 'detalle' => 'Datos institucionales actualizados.', 'noLeida' => false],
    ];

    $menu = [
        ['clave' => 'inicio',  'etiqueta' => 'Inicio y Métricas',   'icono' => 'home'],
        ['clave' => 'cuentas', 'etiqueta' => 'Cuentas y Matrícula', 'icono' => 'users'],
    ];

    $breadcrumbs = [
        ['texto' => 'Inicio', 'url' => null],
        ['texto' => 'Panel de Dirección', 'url' => null],
    ];
@endphp

@section('title', 'Panel Director | Portal UNEFA')
@section('header-subtitle', 'Panel Director')

@section('sidebar')
    @include('partials.dashboard.sidebar', [
        'rol' => 'director',
        'seccionActiva' => $seccionActual,
        'usuario' => $usuario,
        'menu' => $menu,
        'tituloMenu' => 'Dirección Institucional',
    ])
@endsection

@section('breadcrumbs')
    @include('partials.dashboard.breadcrumbs', ['items' => $breadcrumbs])
@endsection

@section('content')
    @if(session('director_status'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800" role="status">
            {{ session('director_status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-bold text-red-700" role="alert">
            <p class="mb-1 font-extrabold">Revise los datos ingresados:</p>
            <ul class="list-disc space-y-0.5 pl-4 font-semibold">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @switch($seccionActual)
        @case('cuentas')
            @include('dashboard.sections.director.cuentas')
            @break

        @case('carnet')
            @php
                $titularCarnet = [
                    'nombreCompleto' => $director['nombre'] ?? 'Director',
                    'nombreCorto'    => $director['nombre'] ?? 'Director',
                    'cedula'         => $director['cedula'] ?? '',
                    'carrera'        => $director['departamento'] ?? 'Dirección General',
                    'carreraCodigo'  => $director['matricula'] ?? 'DIR-0000',
                    'nucleo'         => 'Sede Central UNEFA',
                    'serial'         => $director['matricula'] ?? 'DIR-0000',
                    'vigencia'       => '31/12/2026',
                    'avatarSvg'      => $director['photo_url'] ?? null,
                ];
            @endphp
            <div class="mt-4">
                @include('partials.dashboard.carnet-card', [
                    'modo' => 'anverso',
                    'titular' => $titularCarnet,
                    'qrId' => 'directorCarnetQr',
                ])
            </div>
            @break

        @case('inicio')
        @default
            @include('dashboard.sections.director.inicio')
    @endswitch
@endsection