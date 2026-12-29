<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // ── Headers básicos de seguridad ────────────────────────
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

        // ── CSP según el tipo de request ────────────────────────
        if ($request->is('api/*')) {
            // API: no se renderiza HTML → CSP estricta
            $response->headers->set(
                'Content-Security-Policy',
                "default-src 'none'; frame-ancestors 'none'"
            );
        } else {
            // Web: CSP con nonce para scripts inline
            $nonce = base64_encode(random_bytes(16));
            $request->attributes->set('csp_nonce', $nonce);

            $csp = "default-src 'self'; "
                 . "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval'; "
                 . "style-src 'self' 'unsafe-inline'; "
                 . "img-src 'self' data: blob:; "
                 . "font-src 'self' data:; "
                 . "connect-src 'self'; "
                 . "frame-ancestors 'none'; "
                 . "base-uri 'self'; "
                 . "form-action 'self';";

            $response->headers->set('Content-Security-Policy', $csp);
        }

        return $response;
    }
}