<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceActiveRole
{
    /**
     * Mapa de alias: slug canónico => nombres posibles en BD (todos en minúscula)
     */
    private const ROLE_ALIASES = [
        'student' => [
            'student', 'estudiante', 'alumno', 'alumna',
        ],
        'teacher' => [
            'teacher', 'professor', 'profesor', 'profesora',
            'docente', 'docente ordinario', 'docente contratado',
        ],
        'coordinator' => [
            'academic coordinator', 'coordinator', 'coordinador',
            'coordinador academico', 'coordinador académico',
            'coordinador de carrera', 'coordinador de nucleo',
            'coordinador de núcleo', 'coord. academico',
        ],
        'director' => [
            'director', 'directora',
            'super administrator', 'super admin',
            'superadministrator', 'super administrador',
        ],
    ];

    /**
     * Uso: ->middleware('enforce.role:teacher')
     *      ->middleware('enforce.role:student')
     *      ->middleware('enforce.role:coordinator')
     *      ->middleware('enforce.role:director')
     */
    public function handle(Request $request, Closure $next, string $expectedRoleGroup): Response
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $expectedSlug = $this->toSlug($expectedRoleGroup);

        $activeRole = $request->session()->get('active_role');
        if ($activeRole === null || $activeRole === '') {
            $activeRole = method_exists($user, 'primaryActiveRoleName')
                ? $user->primaryActiveRoleName()
                : null;

            if ($activeRole !== null) {
                $request->session()->put('active_role', $activeRole);
            }
        }

        $actualSlug = $this->toSlug((string) $activeRole);

        if ($actualSlug === $expectedSlug) {
            return $next($request);
        }

        // Redirigir al panel del rol activo real
        return match ($actualSlug) {
            'student'     => redirect()->route('dashboard.estudiante'),
            'teacher'     => redirect()->route('dashboard.profesor'),
            'coordinator' => redirect()->route('dashboard.coordinador'),
            'director'    => redirect()->route('dashboard.director'),
            default       => redirect()->route('dashboard'),
        };
    }

    private function toSlug(string $roleName): string
    {
        $normalized = strtolower(trim($roleName));

        foreach (self::ROLE_ALIASES as $slug => $aliases) {
            if (in_array($normalized, $aliases, true)) {
                return $slug;
            }
        }

        return $normalized;
    }
}