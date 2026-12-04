<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permiso de administración. Uso: ->middleware('admin.can:users.block').
 * Cada rol (supremo, administrador, soporte, analista) tiene su lista de permisos en App\Support\AdminRoles.
 */
class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if ($request->user()?->canAdmin($permission)) {
            return $next($request);
        }

        return response()->json(['message' => 'Tu rol de administración no tiene permiso para esta acción.'], 403);
    }
}
