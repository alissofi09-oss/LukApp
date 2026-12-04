<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad en todas las respuestas:
 * - nosniff: el navegador no "adivina" tipos de archivo (evita ejecutar subidas como scripts)
 * - DENY: la página no se puede meter en un iframe ajeno (evita clickjacking)
 * - Referrer-Policy: no se filtran URL completas a otros sitios
 * - Permissions-Policy: la app no pide cámara, micrófono ni ubicación
 * - HSTS: con HTTPS, el navegador ya no vuelve a usar HTTP
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
