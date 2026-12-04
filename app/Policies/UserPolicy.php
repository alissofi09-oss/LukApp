<?php

namespace App\Policies;

use App\Models\User;

/**
 * Acciones administrativas sobre cuentas (bloquear, borrar, restablecer...):
 * - nadie actúa sobre su propia cuenta desde el panel;
 * - las cuentas de otros administradores solo las toca el administrador supremo;
 * - un administrador supremo no puede ser bloqueado, borrado ni restablecido por nadie.
 */
class UserPolicy
{
    public function manage(User $admin, User $target): bool
    {
        if (! $admin->isAdmin() || $admin->is($target) || $target->isSuperAdmin()) {
            return false;
        }

        return ! $target->isAdmin() || $admin->isSuperAdmin();
    }
}
