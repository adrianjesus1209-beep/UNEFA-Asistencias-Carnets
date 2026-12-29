<?php

namespace App\Http\Middleware;

use App\Support\AuthMessages;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $user = $request->user();

        if (!$user) {
            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => AuthMessages::unauthenticated()], 401)
                : redirect()->route('login');
        }

        $allowedNormalized = array_map(
            static fn (string $role): string => strtolower(trim($role)),
            $allowedRoles
        );

        // ────────────────────────────────────────────────────────
        // Si hay un rol activo en sesión (cambio manual de rol),
        // usarlo como el rol efectivo. Si no, usar los roles de BD.
        // ────────────────────────────────────────────────────────
        $sessionRole = $request->session()->get('active_role');

        if ($sessionRole !== null) {
            $activeRoles = [strtolower(trim((string) $sessionRole))];
        } else {
            $activeRoles = $user->roles()
                ->wherePivot('is_active', 1)
                ->orderBy('hierarchy_level')
                ->pluck('role_name')
                ->map(static fn ($role): string => strtolower(trim((string) $role)))
                ->all();
        }

        $hasAllowedRole = !empty(array_intersect($activeRoles, $allowedNormalized));

        if (!$hasAllowedRole) {
            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => AuthMessages::unauthorizedModule()], 403)
                : abort(403, AuthMessages::unauthorizedModule());
        }

        return $next($request);
    }
}