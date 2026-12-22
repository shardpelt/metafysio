<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells the browser what our pages never do, so it refuses when something slips in. No page runs a script,
 * unless its layout made a nonce for its own: that is only the one for staff (views/app.blade.php).
 */
class SecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->add([
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), geolocation=(), microphone=()',
        ]);

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // Vite's development server is another host, with scripts of its own.
        if (! Vite::isRunningHot()) {
            $response->headers->set('Content-Security-Policy', $this->policy(Vite::cspNonce()));
        }

        return $response;
    }

    private function policy(?string $nonce): string
    {
        return implode('; ', [
            ...$nonce === null
                ? ["default-src 'none'", "font-src 'self'", "img-src 'self'"]
                : ["default-src 'self'", "script-src 'self' 'nonce-{$nonce}'", "img-src 'self' data:"],
            // The components for staff and Laravel's error page have styles in the page itself.
            "style-src 'self' 'unsafe-inline'",
            "form-action 'self'",
            "base-uri 'none'",
            "frame-ancestors 'none'",
        ]);
    }
}
