<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    public const ROLE_USER = 'user';
    public const ROLE_ADMIN = 'admin';

    /** Días que una cuenta eliminada permanece en la papelera antes de borrarse definitivamente. */
    public const RESTORE_GRACE_DAYS = 30;

    /**
     * Atributos asignables masivamente. "role" e "is_blocked" NO se incluyen
     * a propósito: solo se modifican desde código controlado (admin / seeders).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'occupation',
        'password',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @var list<string> */
    protected $appends = ['avatar_url'];

    /** Valores por defecto en memoria (iguales a los DEFAULT de la migración). */
    protected $attributes = [
        'role' => self::ROLE_USER,
        'plan' => 'Usuario',
        'is_blocked' => false,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_access_at' => 'datetime',
            'deleted_at' => 'datetime',
            'is_blocked' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /* ---------------- Relaciones ---------------- */

    public function settings(): HasOne
    {
        return $this->hasOne(UserSetting::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(Movement::class);
    }

    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    public function goalContributions(): HasManyThrough
    {
        return $this->hasManyThrough(GoalContribution::class, Goal::class);
    }

    /* ---------------- Helpers ---------------- */

    /** ¿Tiene acceso al panel de administración? (además de ser usuario con sus finanzas) */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN && $this->admin_role !== null;
    }

    /** A dónde llega al iniciar sesión: el supremo a la administración; los demás, aunque tengan un rol, a sus finanzas. */
    public function homeRoute(): string
    {
        return $this->isSuperAdmin() ? 'admin' : 'dashboard';
    }

    public function isSuperAdmin(): bool
    {
        return $this->admin_role === \App\Support\AdminRoles::SUPER;
    }

    /** ¿Su rol de administración incluye este permiso? (ver App\Support\AdminRoles) */
    public function canAdmin(string $permission): bool
    {
        return $this->isAdmin() && \App\Support\AdminRoles::allows($this->admin_role, $permission);
    }

    /** @return list<string> */
    public function adminPermissions(): array
    {
        return $this->isAdmin() ? \App\Support\AdminRoles::permissions($this->admin_role) : [];
    }

    /** Da, cambia o quita (null) el rol de administración; role se mantiene sincronizado. */
    public function setAdminRole(?string $adminRole): void
    {
        $this->forceFill([
            'admin_role' => $adminRole,
            'role' => $adminRole ? self::ROLE_ADMIN : self::ROLE_USER,
        ])->save();
    }

    /** Devuelve las preferencias del usuario, creándolas con valores por defecto si no existen. */
    public function settingsOrDefault(): UserSetting
    {
        if (! $this->settings) {
            // firstOrCreate evita duplicados y setRelation actualiza la relación ya cargada
            $this->setRelation('settings', $this->settings()->firstOrCreate([]));
        }

        return $this->settings;
    }

    /** Elimina movimientos, metas y notificaciones (conserva la cuenta). */
    public function resetFinancialData(): void
    {
        $this->movements()->withTrashed()->forceDelete();
        $this->goals()->withTrashed()->forceDelete(); // goal_contributions se borran en cascada
        $this->notifications()->delete();
    }

    /* ---------------- Papelera de cuentas ---------------- */

    protected static function booted(): void
    {
        // Al borrar definitivamente se elimina también la foto de perfil
        // (movimientos, metas, abonos y preferencias se van en cascada por FK).
        static::forceDeleting(function (User $user) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $user->tokens()->delete();
            $user->notifications()->delete();
        });
    }

    /** Envía la cuenta a la papelera indicando quién la eliminó (null = el propio usuario). */
    public function moveToTrash(?User $by = null): void
    {
        $this->tokens()->delete(); // revoca accesos API activos
        $this->forceFill(['deleted_by' => $by?->id ?? $this->id])->save();
        $this->delete();
    }

    /** Saca la cuenta de la papelera. */
    public function restoreFromTrash(): void
    {
        $this->forceFill(['deleted_by' => null]);
        $this->restore();
    }

    /** Fecha límite para recuperar la cuenta (null si no está eliminada). */
    public function restorableUntil(): ?Carbon
    {
        return $this->deleted_at?->copy()->addDays(self::RESTORE_GRACE_DAYS);
    }

    public function isRestorable(): bool
    {
        return $this->trashed() && $this->restorableUntil()->isFuture();
    }

    /** El propio usuario solo puede recuperar la cuenta si fue él quien la eliminó. */
    public function deletedBySelf(): bool
    {
        return $this->trashed() && (int) $this->deleted_by === (int) $this->id;
    }

    /**
     * Borra definitivamente las cuentas que superaron el periodo de recuperación.
     * La usa la tarea programada y también el panel de administración, porque
     * hostings como InfinityFree no ejecutan tareas programadas.
     */
    public static function purgeExpiredTrash(): int
    {
        $count = 0;
        static::onlyTrashed()
            ->where('deleted_at', '<=', now()->subDays(static::RESTORE_GRACE_DAYS))
            ->each(function (User $user) use (&$count) {
                $user->forceDelete();
                $count++;
            });

        return $count;
    }

    /** Iniciales para el avatar: "Daniel Gutiérrez" -> "DG". */
    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY);
        if (! $parts) {
            return 'U';
        }
        $first = mb_substr($parts[0], 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : mb_substr($parts[0], 1, 1);

        return mb_strtoupper($first.$last);
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->avatar_path) {
                return null;
            }

            /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
            $disk = Storage::disk('public');

            return $disk->url($this->avatar_path);
        });
    }
}
