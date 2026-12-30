@extends('layouts.dashboard')

@php
    $bannerData = $bannerData ?? [];
    $careers = $careers ?? collect();
    $career = $career ?? null;

    $seccionActual = request()->route('seccion', 'inicio');
    if (!in_array($seccionActual, ['inicio', 'gestion-academica'], true)) {
        $seccionActual = 'inicio';
    }

    // ⚠️ Definir $rol para que las vistas de sección lo hereden
    $rol = 'coordinador';

    $rolMeta = [
        'marcaHeader' => 'UNEFA · COORDINACIÓN',
        'subtituloHeader' => 'Decanato Académico · Supervisión de Carrera',
        'insigniaRol' => 'ROL: COORDINADOR',
        'insigniaClase' => 'border-unefa-gold bg-unefa-gold text-unefa-navy font-black',
        'tituloNotificaciones' => 'Notificaciones de Coordinación',
        'tituloLogout' => '¿Cerrar sesión de coordinación?',
        'mensajeLogout' => 'Se cerrará su sesión en el portal UNEFA.',
        'mensajeExpirada' => 'Tu sesión se cerró automáticamente tras 10 minutos de inactividad.',
    ];

    $usuario = [
        'nombreHeader' => $bannerData['nombre'] ?? 'Coordinador',
        'nombreCompleto' => $bannerData['nombre'] ?? 'Coordinador',
        'nombreMovil' => $bannerData['nombre'] ?? 'Coordinador',
        'cedula' => $bannerData['cedula'] ?? '',
        'subtituloMovil' => ($bannerData['cedula'] ?? '') . ' · Coordinación',
    ];

    $menu = [
        ['clave' => 'inicio',            'etiqueta' => 'Inicio',            'icono' => 'home'],
        ['clave' => 'gestion-academica', 'etiqueta' => 'Gestión Académica', 'icono' => 'calendar'],
    ];

    $breadcrumbs = [
        ['texto' => 'Inicio', 'url' => null],
        ['texto' => 'Panel de Coordinación', 'url' => null],
    ];
@endphp

@section('title', 'Panel Coordinador | Portal UNEFA')
@section('header-subtitle', 'Panel Coordinador')

@section('sidebar')
    @include('partials.dashboard.sidebar', [
        'rol' => 'coordinador',
        'seccionActiva' => $seccionActual,
        'usuario' => $usuario,
        'menu' => $menu,
        'tituloMenu' => 'Gestión de Carrera',
    ])
@endsection

@section('breadcrumbs')
    @include('partials.dashboard.breadcrumbs', ['items' => $breadcrumbs])
@endsection

@section('content')
    @switch($seccionActual)
        @case('gestion-academica')
            @include('dashboard.sections.coordinador.gestion-academica')
            @break

        @case('inicio')
        @default
            @include('dashboard.sections.coordinador.inicio')
    @endswitch
@endsection