<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Evita que el navegador guarde en caché las páginas HTML.
 *
 * Sin estas cabeceras, al cerrar sesión y pulsar "Atrás" el navegador muestra
 * la copia guardada del panel (con los datos del usuario) sin preguntarle al
 * servidor. Con "no-store" el navegador está obligado a pedir la página de nuevo,
 * y como la sesión ya no existe, Laravel redirige al login.
 */
class PreventBackHistory
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Solo páginas HTML: los archivos estáticos y descargas conservan su caché normal
        $type = (string) $response->headers->get('Content-Type', 'text/html');
        if (str_contains($type, 'text/html') || $response->isRedirection()) {
            $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate, max-age=0, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
        }

        return $response;
    }
}
