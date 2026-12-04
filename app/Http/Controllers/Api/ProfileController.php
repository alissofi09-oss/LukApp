<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateAvatarRequest;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->validated());

        return response()->json([
            'message' => 'Perfil actualizado correctamente.',
            'data' => (new UserResource($user))->resolve(),
        ]);
    }

    public function updateAvatar(UpdateAvatarRequest $request): JsonResponse
    {
        $user = $request->user();
        $disk = Storage::disk('public');

        // Nombre aleatorio generado por Laravel (nunca el nombre original del cliente)
        $path = $request->file('avatar')->store('avatars', 'public');

        if ($user->avatar_path && $disk->exists($user->avatar_path)) {
            $disk->delete($user->avatar_path);
        }

        $user->forceFill(['avatar_path' => $path])->save();

        return response()->json([
            'message' => 'Foto de perfil actualizada.',
            'data' => (new UserResource($user))->resolve(),
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->forceFill(['password' => $request->input('password')])->save();

        // Cierra las demás sesiones/tokens del usuario
        $current = $user->currentAccessToken();
        $tokens = $user->tokens();
        if ($current instanceof \Laravel\Sanctum\PersonalAccessToken) {
            $tokens->whereKeyNot($current->getKey());
        }
        $tokens->delete();

        // También se cierran las sesiones abiertas en otros navegadores
        $currentSession = $request->hasSession() ? $request->session()->getId() : null;
        \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)
            ->when($currentSession, fn ($q) => $q->where('id', '!=', $currentSession))->delete();

        PasswordRecoveryController::alert($user, \App\Mail\SecurityAlertMail::PASSWORD_CHANGED);

        return response()->json(['message' => 'Contraseña actualizada correctamente. Se cerraron tus otras sesiones.']);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return response()->json(['message' => 'La cuenta de administrador está protegida y no puede eliminarse.'], 403);
        }

        // No se borra de inmediato: queda en la papelera y se puede recuperar iniciando sesión
        // durante el periodo de gracia. Pasado ese plazo, lukapp:purge-deleted-accounts la borra.
        $user->moveToTrash();

        $message = 'Tu cuenta fue eliminada. Si fue un error, inicia sesión antes del '
            .$user->restorableUntil()->translatedFormat('j \d\e F \d\e Y').' para recuperarla.';

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->flash('status_info', $message); // se muestra en el login
        }

        return response()->json([
            'message' => $message,
            'restorable_until' => $user->restorableUntil()->toIso8601String(),
            'redirect' => route('login'),
        ]);
    }
}
