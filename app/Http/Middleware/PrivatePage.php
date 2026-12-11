<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PrivatePage
{
    public function handle(Request $request, Closure $next): Response
    {
        return self::protect($next($request), ! $request->routeIs('profil'));
    }

    public static function protect(Response $response, bool $private = true): Response
    {
        $headers = [
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'",
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'same-origin',
        ];

        if ($private) {
            $headers['Cache-Control'] = 'private, no-store';
        }

        $response->headers->add($headers);

        return $response;
    }
}
