@extends('layouts.dashboard')

@php
    $bannerData = $bannerData ?? [
        'nombre'       => 'Docente UNEFA',
        'cedula'       => 'V-00000000',
        'departamento' => 'Dpto. Académico',
        'subtitulo'    => 'Dedicación Exclusiva',
        'matricula'    => 'DOC-UNEFA-0000',
    ];

    $seccionActual = request()->route('seccion', 'inicio');
    if (!in_array($seccionActual, ['inicio', 'sesion-activa', 'carga', 'actas'], true)) {
        $seccionActual = 'inicio';
    }

    //  Definir $rol para que las vistas de sección lo hereden
    $rol = 'profesor';

    $rolMeta = [
        'marcaHeader' => 'UNEFA · DOCENTES',
        'subtituloHeader' => 'Vicerrectorado Académico · Control de Cátedra',
        'insigniaRol' => 'ROL: DOCENTE',
        'insigniaClase' => 'border-unefa-gold bg-unefa-gold text-unefa-navy font-black',
        'tituloNotificaciones' => 'Sala Docente',
        'tituloLogout' => '¿Cerrar sesión docente?',
        'mensajeLogout' => 'Se revocará su sesión activa y se desconectará su suscripción a las salas de aula.',
        'mensajeExpirada' => 'Tu sesión docente se cerró automáticamente tras 10 minutos de inactividad.',
    ];

    $usuario = [
        'nombreHeader' => $bannerData['nombre'] ?? 'Docente',
        'nombreCompleto' => $bannerData['nombre'] ?? 'Docente',
        'nombreMovil' => $bannerData['nombre'] ?? 'Docente',
        'cedula' => $bannerData['cedula'] ?? '',
        'subtituloMovil' => ($bannerData['cedula'] ?? '') . ' · Canal STAFF',
    ];

    $menu = [
        ['clave' => 'inicio', 'etiqueta' => 'Inicio',              'icono' => 'home'],
        ['clave' => 'carga',  'etiqueta' => 'Carga Horaria',       'icono' => 'calendar'],
    ];

    $breadcrumbs = [
        ['texto' => 'Inicio', 'url' => null],
        ['texto' => 'Panel Docente', 'url' => null],
    ];
@endphp

@section('title', 'Panel Profesor | Portal UNEFA')
@section('header-subtitle', 'Panel Profesor')

@section('sidebar')
    @include('partials.dashboard.sidebar', [
        'rol' => 'profesor',
        'seccionActiva' => $seccionActual,
        'usuario' => $usuario,
        'menu' => $menu,
        'tituloMenu' => 'Gestión de Cátedra',
    ])
@endsection

@section('breadcrumbs')
    @include('partials.dashboard.breadcrumbs', ['items' => $breadcrumbs])
@endsection

@section('content')
    @switch($seccionActual)
        @case('carga')
            @include('dashboard.sections.profesor.carga')
            @break

        @case('actas')
            @include('dashboard.sections.profesor.actas')
            @break

        @case('inicio')
        @default
            @include('dashboard.sections.profesor.inicio')
    @endswitch
@endsection