<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Enforce strict HTTP security response headers and per-request CSP nonces.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = $request->is('api/*') ? null : Vite::useCspNonce();

        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set('X-Permitted-Cross-Domain-Policies', 'none');

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if ($request->is('api/*')) {
            $headers->set('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");
            $headers->set('Cache-Control', 'no-store, private');
        } elseif ($nonce !== null) {
            $headers->set('Content-Security-Policy', $this->buildWebCsp($nonce));
        }

        return $response;
    }

    protected function buildWebCsp(string $nonce): string
    {
        $hotOrigins = [];
        if (app()->environment('local') && Vite::isRunningHot()) {
            $hotOrigins = [
                'http://127.0.0.1:5173',
                'http://localhost:5173',
                'ws://127.0.0.1:5173',
                'ws://localhost:5173',
            ];
        }

        $scriptExtra = implode(' ', array_filter([
            "'self'",
            "'nonce-{$nonce}'",
            ...array_filter($hotOrigins, fn (string $o): bool => str_starts_with($o, 'http')),
        ]));

        $styleExtra = implode(' ', array_filter([
            "'self'",
            "'unsafe-inline'",
            ...array_filter($hotOrigins, fn (string $o): bool => str_starts_with($o, 'http')),
        ]));

        $connectExtra = implode(' ', array_filter([
            "'self'",
            ...$hotOrigins,
        ]));

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "object-src 'none'",
            "script-src {$scriptExtra}",
            "style-src {$styleExtra}",
            "img-src 'self' data: https://tile.openstreetmap.org https://*.tile.openstreetmap.org",
            "font-src 'self' data:",
            "connect-src {$connectExtra}",
        ];

        return implode('; ', $directives);
    }
}
