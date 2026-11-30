<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Add a conservative, nonce-based security header policy to web responses.
 *
 * The nonce is shared with Vite so generated asset tags and the small inline
 * bootstrap scripts in the layouts remain executable without allowing arbitrary
 * inline scripts. HSTS is only sent when Laravel already knows the request is
 * HTTPS, so local HTTP development is not broken.
 */
class AddSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(18));

        $request->attributes->set('csp-nonce', $nonce);
        Vite::useCspNonce($nonce);

        $response = $next($request);

        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($nonce));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), accelerometer=(), gyroscope=(), magnetometer=()');

        // Only advertise HTTPS enforcement after HTTPS has actually been used.
        if ($request->secure() && app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    private function contentSecurityPolicy(string $nonce): string
    {
        // Vite's dev server uses a local WebSocket for hot reloading. That is
        // only useful outside production, so production stays strict.
        $connectSources = app()->isProduction()
            ? "'self'"
            : "'self' ws: wss:";

        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'none'",
            "form-action 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            // The bespoke UI sets inline CSS custom properties from JS, so
            // style attributes must remain allowed. Scripts stay nonce-only.
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            "connect-src {$connectSources}",
            "media-src 'self' blob:",
            "worker-src 'self' blob:",
        ]);
    }
}
