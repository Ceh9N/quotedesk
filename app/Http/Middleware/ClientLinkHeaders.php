<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The address of these pages is the key to them, so it must not spread. */
class ClientLinkHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // A cached copy would still open after the link expires.
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
