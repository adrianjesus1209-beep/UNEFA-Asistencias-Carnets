<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\EnforceActiveRole;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\UserAccount;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        $middleware->alias([
            'active.user'  => EnsureUserIsActive::class,
            'role'         => EnsureRole::class,
            'enforce.role' => EnforceActiveRole::class, // 👈 NUEVO
        ]);

        $middleware->redirectGuestsTo(fn (Request $request) => route('login'));

        $middleware->redirectUsersTo(function (Request $request) {
            $user = $request->user();

            if (!$user instanceof UserAccount) {
                return route('login');
            }

            $roleName = $user->primaryActiveRoleName();

            return match ($roleName) {
                'Super Administrator', 'Director' => route('dashboard.director'),
                'Academic Coordinator'            => route('dashboard.coordinador'),
                'Teacher'                         => route('dashboard.profesor'),
                'Student'                         => route('dashboard.estudiante'),
                default                           => route('login'),
            };
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        
    })->create();