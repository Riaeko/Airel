<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Prevent secret /s/{token} URLs from leaking via Referer when clicking external links.
        $referrerPolicy = $request->is('s/*')
            ? 'no-referrer'
            : 'strict-origin-when-cross-origin';
        $response->headers->set('Referrer-Policy', $referrerPolicy);

        return $response;
    }
}
