<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GoalResource;
use App\Http\Resources\MovementResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Papelera de movimientos y metas del usuario.
 *   GET    /api/trash?type=movements|goals          lo eliminado en los últimos 30 días
 *   PUT    /api/trash/{type}/{id}/restore            restaurar
 *   DELETE /api/trash/{type}/{id}                    borrar definitivamente
 *   DELETE /api/trash?type=movements|goals           vaciar la papelera
 * Lo que lleva más de 30 días en la papelera se borra solo.
 */
class TrashController extends Controller
{
    public const DAYS = 30;

    private const TYPES = ['movements', 'goals'];

    public function index(Request $request): JsonResponse
    {
        $type = $this->type($request->query('type'));
        $user = $request->user();
        $this->purgeExpired($user);

        $items = $this->relation($user, $type)->onlyTrashed()->latest('deleted_at')
            ->when($type === 'movements', fn ($q) => $q->with('category'))
            ->limit(200)->get();

        $resource = $type === 'movements' ? MovementResource::class : GoalResource::class;

        return response()->json([
            'data' => $items->map(fn ($item) => [
                ...(new $resource($item))->resolve(),
                'deleted_at' => $item->deleted_at->toIso8601String(),
                'purge_at' => $item->deleted_at->copy()->addDays(self::DAYS)->toIso8601String(),
            ])->values(),
            'days' => self::DAYS,
        ]);
    }

    public function restore(Request $request, string $type, int $id): JsonResponse
    {
        $item = $this->relation($request->user(), $this->type($type))->onlyTrashed()->findOrFail($id);
        $item->restore();

        return response()->json(['message' => $type === 'movements' ? 'Movimiento restaurado.' : 'Meta restaurada.']);
    }

    public function destroy(Request $request, string $type, int $id): JsonResponse
    {
        $item = $this->relation($request->user(), $this->type($type))->onlyTrashed()->findOrFail($id);
        $item->forceDelete();

        return response()->json(['message' => 'Eliminado definitivamente.']);
    }

    public function empty(Request $request): JsonResponse
    {
        $type = $this->type($request->query('type'));
        $count = 0;
        $this->relation($request->user(), $type)->onlyTrashed()->each(function ($item) use (&$count) {
            $item->forceDelete();
            $count++;
        });

        return response()->json(['message' => $count === 1 ? '1 elemento eliminado definitivamente.' : "{$count} elementos eliminados definitivamente.", 'deleted' => $count]);
    }

    /** Borra lo que lleva más de 30 días en la papelera (no hace falta tarea programada). */
    public static function purgeExpired(User $user): void
    {
        $limit = now()->subDays(self::DAYS);
        $user->movements()->onlyTrashed()->where('deleted_at', '<=', $limit)->forceDelete();
        $user->goals()->onlyTrashed()->where('deleted_at', '<=', $limit)->forceDelete();
    }

    private function type(?string $type): string
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        return $type;
    }

    private function relation(User $user, string $type): HasMany
    {
        return $type === 'movements' ? $user->movements() : $user->goals();
    }
}
