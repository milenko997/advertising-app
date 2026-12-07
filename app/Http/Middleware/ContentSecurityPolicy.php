<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ContentSecurityPolicy
{
    public function handle(Request $request, Closure $next)
    {
        if (!app()->environment('local')) {
            $nonce = base64_encode(random_bytes(16));
            view()->share('cspNonce', $nonce);
        }

        $response = $next($request);

        if (app()->environment('local')) {
            return $response;
        }

        // Google reCAPTCHA v3 (www.google.com, www.gstatic.com) and Google Analytics
        // (googletagmanager.com, *.google-analytics.com) must be allowed explicitly,
        // otherwise their scripts are blocked and reCAPTCHA silently stops working.
        $google    = 'https://www.google.com https://www.gstatic.com';
        $analytics = 'https://www.googletagmanager.com https://*.google-analytics.com https://*.analytics.google.com';

        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' {$google} {$analytics}",
            "style-src 'self' https://fonts.googleapis.com 'unsafe-inline'",
            "font-src 'self' https://fonts.gstatic.com",
            "img-src 'self' data: blob: {$analytics}",
            "connect-src 'self' https://www.google.com {$analytics}",
            "frame-src https://www.google.com https://recaptcha.google.com",
            "object-src 'none'",
            "base-uri 'self'",
            "frame-ancestors 'none'",
        ]));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        return $response;
    }
}
