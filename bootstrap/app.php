<?php

use App\Exceptions\ApiException;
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
            'active.user' => EnsureUserIsActive::class,
            'role'        => EnsureRole::class,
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
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e): bool {
            return $request->is('api/*') || $request->expectsJson();
        });

        // ApiException → JSON estructurado { ok, code, message, errors }
        $exceptions->render(function (ApiException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'ok'      => false,
                    'code'    => $e->codeError(),
                    'message' => $e->getMessage(),
                    'errors'  => $e->errors(),
                ], $e->statusCode());
            }
            return null; // deja que Laravel use su render HTML por defecto
        });

        // ValidationException → JSON estructurado
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'ok'      => false,
                    'code'    => 'VALIDATION_ERROR',
                    'message' => $e->getMessage(),
                    'errors'  => $e->errors(),
                ], 422);
            }
            return null;
        });

        // AuthenticationException → JSON
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'ok'      => false,
                    'code'    => 'UNAUTHORIZED',
                    'message' => 'No autenticado.',
                    'errors'  => [],
                ], 401);
            }
            return null;
        });

        // ModelNotFoundException → JSON
        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'ok'      => false,
                    'code'    => 'NOT_FOUND',
                    'message' => 'Recurso no encontrado.',
                    'errors'  => [],
                ], 404);
            }
            return null;
        });

        // NotFoundHttpException → JSON
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'ok'      => false,
                    'code'    => 'NOT_FOUND',
                    'message' => 'Ruta no encontrada.',
                    'errors'  => [],
                ], 404);
            }
            return null;
        });
    })->create();