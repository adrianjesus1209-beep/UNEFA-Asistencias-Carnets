@extends('layouts.dashboard')

@php
    $seccionActual = request()->route('seccion', request()->query('seccion', 'inicio'));
    if (!in_array($seccionActual, ['inicio', 'asistencia', 'horario'], true)) {
        $seccionActual = 'inicio';
    }

    // ⚠️ Definir $rol para que las vistas de sección lo hereden
    $rol = 'estudiante';

    $rolMeta = [
        'marcaHeader' => 'UNEFA · ESTUDIANTES',
        'subtituloHeader' => 'Vicerrectorado Académico · Control de Estudios',
        'insigniaRol' => 'ROL: ESTUDIANTE',
        'insigniaClase' => 'border-unefa-gold bg-unefa-navy-soft text-unefa-gold font-extrabold',
        'tituloNotificaciones' => 'Notificaciones',
        'tituloLogout' => '¿Cerrar sesión estudiantil?',
        'mensajeLogout' => 'Se cerrará tu sesión en el portal UNEFA.',
        'mensajeExpirada' => 'Tu sesión se cerró automáticamente tras 10 minutos de inactividad. Inicia sesión nuevamente.',
    ];

    $usuario = [
        'nombreHeader' => $estudiante['nombre'] ?? 'Estudiante',
        'nombreCompleto' => $estudiante['nombre'] ?? 'Estudiante',
        'nombreMovil' => $estudiante['nombre'] ?? 'Estudiante',
        'cedula' => $estudiante['cedula'] ?? '',
        'subtituloMovil' => ($estudiante['cedula'] ?? '') . ' · ' . ($periodo['nombre'] ?? 'Sin período'),
    ];

    $menu = [
        ['clave' => 'inicio', 'etiqueta' => 'Inicio', 'icono' => 'home'],
        ['clave' => 'asistencia', 'etiqueta' => 'Historial de Asistencia', 'icono' => 'check-square'],
        ['clave' => 'horario', 'etiqueta' => 'Horario y Materias', 'icono' => 'calendar'],
    ];

    $breadcrumbs = [
        ['texto' => 'Inicio', 'url' => null],
        ['texto' => 'Panel Principal', 'url' => null],
    ];
@endphp

@section('title', 'Panel Estudiante | Portal UNEFA')
@section('header-subtitle', 'Panel Estudiante')
@section('descripcion', 'Panel del estudiante del Sistema Integral de Asistencias y Carnetización Digital de la UNEFA. Período académico ' . ($periodo['nombre'] ?? ''))

@section('sidebar')
    @include('partials.dashboard.sidebar', [
        'rol' => 'estudiante',
        'seccionActiva' => $seccionActual,
        'usuario' => $usuario,
        'menu' => $menu,
        'tituloMenu' => 'Navegación Académica',
    ])
@endsection

@section('breadcrumbs')
    @include('partials.dashboard.breadcrumbs', ['items' => $breadcrumbs])
@endsection

@section('content')
    @if(session('student_status'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800" role="status">
            {{ session('student_status') }}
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
        @case('asistencia')
            @include('dashboard.sections.estudiante.asistencia')
            @break

        @case('horario')
            @include('dashboard.sections.estudiante.horario')
            @break

        @case('inicio')
        @default
            @include('dashboard.sections.estudiante.inicio')
    @endswitch
@endsection