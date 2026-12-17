<?php

/*
|--------------------------------------------------------------------------
| Bootstrap de la vista previa Blade (UnefaWeb)
|--------------------------------------------------------------------------
|
| Monta el compilador real de Blade (illuminate/view) sin instalar el
| framework Laravel completo, y define los helpers route() y asset()
| que usan las vistas.
|
*/

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;

// Raiz del portal (UnefaWeb).
$unefaBase = dirname(__DIR__, 2);

if (!defined('UNEFA_BASE_PATH')) {
    define('UNEFA_BASE_PATH', $unefaBase);
}

// Mapa de nombres de ruta a paths (espejo de routes/web.php).
if (!function_exists('route')) {
    function route(string $name, array $params = []): string
    {
        if ($name === 'dashboard') {
            $rol = $params['rol'] ?? 'estudiante';
            $seccion = $params['seccion'] ?? 'inicio';

            if ($seccion === 'inicio') {
                return '/dashboard/' . rawurlencode((string) $rol);
            }

            return '/dashboard/' . rawurlencode((string) $rol) . '/' . rawurlencode((string) $seccion);
        }

        if ($name === 'super-admin.respaldos.descargar') {
            $archivo = isset($params['archivo']) ? '/' . rawurlencode((string) $params['archivo']) : '';
            return '/dashboard/super-admin/respaldos/descargar' . $archivo;
        }

        $rutas = [
            'landing' => '/landing',
            'login' => '/login',
            'login.submit' => '/login',
            'registro' => '/registro',
            'registro.submit' => '/registro',
            'dashboard.estudiante' => '/dashboard/estudiante',
            'dashboard.profesor' => '/dashboard/profesor',
            'dashboard.coordinador' => '/dashboard/coordinador',
            'dashboard.director' => '/dashboard/director',
            'dashboard.super-admin' => '/dashboard/super-admin',
            'coordinador.periodos.estado' => '/dashboard/coordinador/periodos/estado',
            'coordinador.secciones.store' => '/dashboard/coordinador/secciones',
            'coordinador.inscripciones.validar' => '/dashboard/coordinador/inscripciones/validar',
            'coordinador.carnetizacion.revisar' => '/dashboard/coordinador/carnetizacion/revisar',
            'coordinador.carnetizacion.emitir-lote' => '/dashboard/coordinador/carnetizacion/emitir-lote',
            'director.coordinadores.asignar' => '/dashboard/director/coordinadores/asignar',
            'director.coordinadores.remover' => '/dashboard/director/coordinadores/remover',
            'super-admin.carreras.store' => '/dashboard/super-admin/carreras',
            'super-admin.carreras.update' => '/dashboard/super-admin/carreras/actualizar',
            'super-admin.coordinadores.asignar' => '/dashboard/super-admin/coordinadores/asignar',
            'super-admin.seguridad.pin-reset' => '/dashboard/super-admin/seguridad/pin-reset',
            'super-admin.seguridad.codigo-generar' => '/dashboard/super-admin/seguridad/codigo-generar',
            'super-admin.seguridad.codigo-invalidar' => '/dashboard/super-admin/seguridad/codigo-invalidar',
            'super-admin.respaldos.ejecutar' => '/dashboard/super-admin/respaldos/ejecutar',
        ];

        if (!isset($rutas[$name])) {
            throw new InvalidArgumentException("Ruta desconocida para la vista previa: {$name}");
        }

        return $rutas[$name];
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return 'preview-csrf-token';
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}

// Los assets se sirven desde public/ en la raiz del servidor.
if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return '/' . ltrim($path, '/');
    }
}

// Resuelve la vista y los datos iniciales para cada path (espejo de routes/web.php).
function unefa_resolver_path(string $path): ?array
{
    static $mapa = [
        '/landing' => ['vista' => 'landing.index', 'data' => []],
        '/login' => ['vista' => 'auth.login', 'data' => []],
        '/registro' => ['vista' => 'auth.registro', 'data' => []],
    ];

    if (isset($mapa[$path])) {
        return $mapa[$path];
    }

    $rolesPermitidos = ['estudiante', 'profesor', 'coordinador', 'director', 'super-admin'];

    if ($path === '/dashboard') {
        $rol = (string) ($_GET['rol'] ?? '');
        $seccion = (string) ($_GET['seccion'] ?? 'inicio');

        if (!in_array($rol, $rolesPermitidos, true)) {
            return ['redirect' => '/login'];
        }

        return [
            'vista' => 'dashboard.index',
            'data' => [
                'rol' => $rol,
                'seccion' => $seccion ?: 'inicio',
            ],
        ];
    }

    if (preg_match('#^/dashboard/(estudiante|profesor|coordinador|director|super-admin)(?:/([a-z0-9-]+))?$#', $path, $coincidencias)) {
        $rol = (string) ($_GET['rol'] ?? $coincidencias[1]);
        if (!in_array($rol, $rolesPermitidos, true)) {
            return ['redirect' => '/login'];
        }

        return [
            'vista' => 'dashboard.index',
            'data' => [
                'rol' => $rol,
                'seccion' => (string) ($_GET['seccion'] ?? ($coincidencias[2] ?? 'inicio')),
            ],
        ];
    }

    if (str_starts_with($path, '/dashboard/')) {
        return ['redirect' => '/login'];
    }

    return null;
}

function unefa_vista_por_path(string $path): ?string
{
    $resuelto = unefa_resolver_path($path);

    return $resuelto['vista'] ?? null;
}

// Crea la factory de vistas (compilador Blade real con cache en disco).
function unefa_view_factory(): Factory
{
    static $factory = null;

    if ($factory !== null) {
        return $factory;
    }

    $base = UNEFA_BASE_PATH;
    $cachePath = $base . '/tools/preview/cache';

    if (!is_dir($cachePath)) {
        mkdir($cachePath, 0777, true);
    }

    $files = new Filesystem;
    $compiler = new BladeCompiler($files, $cachePath);

    $resolver = new EngineResolver;
    $resolver->register('blade', fn () => new CompilerEngine($compiler, $files));

    $finder = new FileViewFinder($files, [$base . '/resources/views']);
    $events = new Dispatcher;

    $factory = new Factory($resolver, $finder, $events);

    return $factory;
}

// Renderiza una vista Blade y devuelve el HTML.
function unefa_render(string $vista, array $data = []): string
{
    return unefa_view_factory()->make($vista, $data)->render();
}

// Version de contenido: maxima fecha de modificacion de las vistas.
function unefa_vistas_version(): int
{
    $max = 0;
    $directorio = UNEFA_BASE_PATH . '/resources/views';

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directorio, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $archivo) {
        if ($archivo->isFile() && str_ends_with($archivo->getFilename(), '.blade.php')) {
            $max = max($max, $archivo->getMTime());
        }
    }

    return $max;
}
