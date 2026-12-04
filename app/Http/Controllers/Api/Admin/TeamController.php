<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Support\AdminRoles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Equipo de administración (solo el administrador supremo):
 *   GET /api/admin/team                 administradores actuales y el catálogo de roles
 *   PUT /api/admin/team  {email, admin_role}   nombrar, cambiar o quitar (admin_role = null) un rol
 * La persona sigue siendo usuario con sus finanzas: el rol solo le agrega el panel de administración.
 */
class TeamController extends Controller
{
    public function index(): JsonResponse
    {
        $admins = User::query()->whereNotNull('admin_role')->orderByRaw("admin_role = 'super' DESC")->orderBy('name')->get();

        return response()->json([
            'data' => UserResource::collection($admins)->resolve(),
            'roles' => AdminRoles::catalog(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'admin_role' => ['nullable', Rule::in(AdminRoles::ALL)],
        ], ['email.required' => 'Escribe el correo de la persona.']);

        $target = User::where('email', mb_strtolower(trim($data['email'])))->first();
        if (! $target) {
            return $this->invalid('email', 'No hay ninguna cuenta con ese correo. La persona debe registrarse primero.');
        }
        if ($target->is($request->user())) {
            return $this->invalid('email', 'No puedes cambiar tu propio rol.');
        }
        if ($target->is_blocked) {
            return $this->invalid('email', 'La cuenta está bloqueada; desbloquéala antes de darle un rol.');
        }

        $role = $data['admin_role'] ?? null;
        // Nunca puede quedar el sistema sin un administrador supremo
        if ($target->admin_role === AdminRoles::SUPER && $role !== AdminRoles::SUPER
            && User::where('admin_role', AdminRoles::SUPER)->count() <= 1) {
            return $this->invalid('admin_role', 'Debe quedar al menos un administrador supremo.');
        }

        $before = $target->admin_role;
        $target->setAdminRole($role);

        if ($before !== $role) {
            $target->notify(new AppNotification(
                $role ? 'Nuevo rol de administración' : 'Rol de administración retirado',
                $role ? 'Ahora eres '.AdminRoles::label($role).' en LukApp. Encontrarás el panel de administración en el menú.'
                    : 'Ya no tienes acceso al panel de administración. Tu cuenta y tus finanzas siguen igual.',
                'info'
            ));
        }

        return response()->json([
            'message' => $role ? $target->name.' ahora es '.AdminRoles::label($role).'.' : 'Se quitó el rol de administración a '.$target->name.'.',
            'data' => (new UserResource($target))->resolve(),
        ]);
    }

    private function invalid(string $field, string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'errors' => [$field => [$message]]], 422);
    }
}
