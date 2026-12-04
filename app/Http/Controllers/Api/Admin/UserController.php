<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Services\AdminService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class UserController extends Controller
{
    /**
     * GET /api/admin/users?q=texto&status=activo|bloqueado|eliminado&sort=recientes|nombre|acceso&page=1&per_page=15
     * "eliminado" lista la papelera (cuentas recuperables).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:activo,bloqueado,eliminado'],
            'sort' => ['nullable', 'in:recientes,nombre,acceso'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        User::purgeExpiredTrash(); // la papelera se vacía sola aunque el hosting no tenga cron
        $status = $f['status'] ?? null;

        $users = User::query()
            ->when($status === 'eliminado', fn (Builder $q) => $q->onlyTrashed()->latest('deleted_at'))
            ->when($f['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $q->where(fn (Builder $w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when(in_array($status, ['activo', 'bloqueado'], true), fn (Builder $q) => $q->where('is_blocked', $status === 'bloqueado'))
            ->withCount(['movements', 'goals'])
            ->tap(fn (Builder $q) => match ($f['sort'] ?? 'recientes') {
                'nombre' => $q->orderBy('name'),
                'acceso' => $q->orderByRaw('last_access_at IS NULL')->orderByDesc('last_access_at'),
                default => $q->latest(),
            })
            ->orderByDesc('id')
            ->paginate($f['per_page'] ?? 15)
            ->withQueryString();

        return UserResource::collection($users);
    }

    /** GET /api/admin/users/summary — contadores para las tarjetas del módulo de usuarios. */
    public function summary(): JsonResponse
    {
        User::purgeExpiredTrash();
        $base = User::query();

        return response()->json(['data' => [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->where('is_blocked', false)->count(),
            'blocked' => (clone $base)->where('is_blocked', true)->count(),
            'trashed' => (clone $base)->onlyTrashed()->count(),
            'newThisMonth' => (clone $base)->where('created_at', '>=', now()->startOfMonth())->count(),
            'graceDays' => User::RESTORE_GRACE_DAYS,
        ]]);
    }

    public function show(User $user, AdminService $service): JsonResponse
    {
        return response()->json([
            'data' => (new UserResource($user))->resolve() + $service->userDetails($user),
        ]);
    }

    /** PUT /api/admin/users/{user}/block  { "blocked": true|false } */
    public function updateBlock(Request $request, User $user): JsonResponse
    {
        Gate::authorize('manage', $user);
        $data = $request->validate(['blocked' => ['required', 'boolean']]);

        $user->forceFill(['is_blocked' => $data['blocked']])->save();
        if ($user->is_blocked) {
            $user->tokens()->delete(); // revoca accesos API activos
        }

        return response()->json([
            'message' => $user->is_blocked ? 'Cuenta suspendida.' : 'Acceso restaurado.',
            'data' => (new UserResource($user))->resolve(),
        ]);
    }

    /** DELETE /api/admin/users/{user}/data — elimina movimientos, metas y notificaciones (conserva la cuenta). */
    /**
     * PUT /api/admin/users/{user}/password — el usuario olvidó su contraseña:
     * se genera una temporal, se cierran sus sesiones y tokens, y el admin se la entrega.
     */
    public function resetPassword(User $user): JsonResponse
    {
        Gate::authorize('manage', $user);

        $temporary = Str::password(10, symbols: false);
        $user->forceFill(['password' => $temporary])->save();
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        \App\Http\Controllers\Api\PasswordRecoveryController::alert($user, \App\Mail\SecurityAlertMail::PASSWORD_CHANGED);
        $user->notify(new AppNotification('Contraseña restablecida', 'Un administrador restableció tu contraseña. Cámbiala en Configuración › Seguridad.', 'warning'));

        return response()->json([
            'message' => 'Contraseña restablecida. Entrégasela al usuario y pídele que la cambie.',
            'temporary_password' => $temporary,
        ]);
    }

    public function resetData(User $user): JsonResponse
    {
        Gate::authorize('manage', $user);
        $user->resetFinancialData();

        return response()->json(['message' => 'Datos del usuario eliminados. La cuenta se conserva.']);
    }

    /** DELETE /api/admin/users/{user} — envía la cuenta a la papelera (recuperable). */
    public function destroy(Request $request, User $user): JsonResponse
    {
        Gate::authorize('manage', $user);
        $user->moveToTrash($request->user());

        return response()->json([
            'message' => 'Usuario enviado a la papelera. Puedes restaurarlo durante '.User::RESTORE_GRACE_DAYS.' días.',
            'data' => (new UserResource($user))->resolve(),
        ]);
    }

    /** PUT /api/admin/users/{user}/restore — recupera una cuenta eliminada por error. */
    public function restore(User $user): JsonResponse
    {
        Gate::authorize('manage', $user);

        if (! $user->trashed()) {
            return response()->json(['message' => 'La cuenta no está eliminada.'], 422);
        }

        $user->restoreFromTrash();
        $user->notify(new AppNotification('Cuenta recuperada', 'Un administrador restauró tu cuenta y todos tus datos.', 'success'));

        return response()->json([
            'message' => 'Cuenta restaurada con todos sus datos.',
            'data' => (new UserResource($user))->resolve(),
        ]);
    }

    /** DELETE /api/admin/users/{user}/force — borrado definitivo (solo desde la papelera). */
    public function forceDestroy(User $user): JsonResponse
    {
        Gate::authorize('manage', $user);

        if (! $user->trashed()) {
            return response()->json(['message' => 'Primero envía la cuenta a la papelera.'], 422);
        }

        $user->forceDelete(); // cascada: movimientos, metas, abonos, preferencias

        return response()->json(['message' => 'Usuario eliminado permanentemente.']);
    }
}
