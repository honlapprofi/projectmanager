<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Biztonsági HTTP-fejlécek: CSP (nonce alapú szkriptekkel), kattintáseltérítés
 * elleni védelem, MIME-szimatolás tiltása, HSTS, Referrer és Permissions policy.
 */
final class SecurityHeaders
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();

        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->remove('X-Powered-By');

        if (config()->boolean('projectmanager.security_headers.hsts') && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (config()->boolean('projectmanager.security_headers.csp') && ! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        $nonce = Vite::cspNonce();
        $devServer = '';

        // Fejlesztői Vite szerver (npm run dev) engedélyezése helyben.
        if (Vite::isRunningHot()) {
            $hot = trim((string) file_get_contents(public_path('hot')));
            $wsHot = preg_replace('#^http#', 'ws', $hot);
            $devServer = ' '.$hot.' '.$wsHot;
        }

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'".$devServer,
            "style-src 'self' 'unsafe-inline'".$devServer,
            "img-src 'self' data: blob:",
            "font-src 'self' data:".$devServer,
            "connect-src 'self'".$devServer,
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
