<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usa el idioma que el usuario eligió en Configuración › Apariencia (es | en)
 * para los mensajes de validación de Laravel y los nombres de meses y días.
 */
class SetUserLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user() ?? auth('sanctum')->user();
        $language = $user?->settings?->language;

        if (in_array($language, ['es', 'en'], true)) {
            app()->setLocale($language);
            Carbon::setLocale($language);
        }

        return $next($request);
    }
}
