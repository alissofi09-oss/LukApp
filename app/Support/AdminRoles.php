<?php

namespace App\Support;

/**
 * Roles de administración y lo que puede hacer cada uno.
 * Cualquier cuenta es usuario (tiene sus finanzas); además puede tener UN rol de administración.
 *
 *  - super     Administrador supremo: todo, incluido nombrar y quitar administradores.
 *  - admin     Administrador: gestiona usuarios (incluido borrar) y ve estadísticas y sistema.
 *  - soporte   Soporte: ayuda a los usuarios (ver, bloquear, restaurar, restablecer contraseña). No borra.
 *  - analista  Analista: solo consulta (panel, estadísticas, sistema y lista de usuarios).
 */
final class AdminRoles
{
    public const SUPER = 'super';
    public const ADMIN = 'admin';
    public const SUPPORT = 'soporte';
    public const ANALYST = 'analista';

    public const ALL = [self::SUPER, self::ADMIN, self::SUPPORT, self::ANALYST];

    /** Permiso => qué permite (también se muestra en el panel). */
    public const PERMISSIONS = [
        'dashboard.view' => 'Ver el panel general',
        'users.view' => 'Ver usuarios y sus detalles',
        'users.block' => 'Bloquear y desbloquear cuentas',
        'users.reset_password' => 'Restablecer contraseñas',
        'users.restore' => 'Restaurar cuentas de la papelera',
        'users.delete' => 'Enviar cuentas a la papelera',
        'users.reset_data' => 'Borrar los datos financieros de un usuario',
        'users.force_delete' => 'Borrar cuentas definitivamente',
        'stats.view' => 'Ver estadísticas globales',
        'system.view' => 'Ver el estado del sistema',
        'admins.manage' => 'Nombrar y quitar administradores',
    ];

    private const ROLE_PERMISSIONS = [
        self::SUPER => ['*'],
        self::ADMIN => ['dashboard.view', 'users.view', 'users.block', 'users.reset_password', 'users.restore', 'users.delete',
            'users.reset_data', 'users.force_delete', 'stats.view', 'system.view'],
        self::SUPPORT => ['dashboard.view', 'users.view', 'users.block', 'users.reset_password', 'users.restore'],
        self::ANALYST => ['dashboard.view', 'users.view', 'stats.view', 'system.view'],
    ];

    public const LABELS = [
        self::SUPER => 'Administrador supremo',
        self::ADMIN => 'Administrador',
        self::SUPPORT => 'Soporte',
        self::ANALYST => 'Analista',
    ];

    /** @return list<string> */
    public static function permissions(?string $role): array
    {
        $list = self::ROLE_PERMISSIONS[$role] ?? [];

        return $list === ['*'] ? array_keys(self::PERMISSIONS) : $list;
    }

    public static function allows(?string $role, string $permission): bool
    {
        return in_array($permission, self::permissions($role), true);
    }

    /** Nombre del panel para el menú: "Panel de soporte", "Panel de análisis"... */
    public static function panelLabel(?string $role): string
    {
        return match ($role) {
            self::SUPPORT => 'Panel de soporte',
            self::ANALYST => 'Panel de análisis',
            default => 'Panel de administración',
        };
    }

    public static function label(?string $role): ?string
    {
        return self::LABELS[$role] ?? null;
    }

    /** Lista para mostrar en pantalla: [{role, label, permissions:[...]}]. */
    public static function catalog(): array
    {
        return array_map(fn (string $role) => [
            'role' => $role,
            'label' => self::LABELS[$role],
            'permissions' => array_map(fn ($p) => self::PERMISSIONS[$p], self::permissions($role)),
        ], self::ALL);
    }
}
