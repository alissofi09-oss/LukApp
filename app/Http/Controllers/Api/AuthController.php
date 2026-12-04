<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Mail\SecurityAlertMail;
use App\Models\User;
use App\Models\VerificationCode;
use App\Notifications\AppNotification;
use App\Services\SecurityCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use RuntimeException;

/**
 * Autenticación híbrida con Laravel Sanctum:
 *  - Navegador (mismo dominio): sesión con cookie + protección CSRF.
 *  - Clientes externos (Postman/móvil): token Bearer en la respuesta.
 */
class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        // Una cuenta nueva SIEMPRE empieza vacía: sin movimientos, metas ni ingresos de ejemplo.
        $user = DB::transaction(function () use ($request) {
            $user = User::create($request->safe()->only(['name', 'email', 'phone', 'occupation', 'password']));
            $user->settingsOrDefault();
            $user->notify(new AppNotification('Bienvenido a LukApp', 'Tu panel financiero ya está listo. Empieza registrando tu primer movimiento.', 'info'));

            return $user;
        });

        return $this->authenticated($request, $user, true, 'Registro exitoso. Preparando tu panel...', 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->findByCredentials($request);

        // Mensaje genérico: no revela si el correo existe
        if (! $user) {
            return response()->json(['message' => 'Correo o contraseña incorrectos.'], 401);
        }

        // Cuenta en la papelera: se informa cómo recuperarla en lugar de iniciar sesión
        if ($user->trashed()) {
            return $this->trashedAccountResponse($user);
        }

        if ($user->is_blocked) {
            return response()->json(['message' => 'Tu cuenta ha sido suspendida por un administrador.'], 403);
        }

        $user->forceFill(['last_access_at' => now()])->save();

        return $this->authenticated($request, $user, $request->boolean('remember', false), 'Sesión iniciada. Redirigiendo...');
    }

    /**
     * POST /api/auth/restore-account  { email, password }
     * Recupera una cuenta que el propio usuario eliminó (por error) dentro del periodo de gracia.
     */
    /**
     * Recuperar una cuenta eliminada, paso 1: correo + contraseña correctos -> se envía un código al correo.
     * Así, aunque alguien conozca la contraseña, sin acceso al correo no puede recuperar la cuenta.
     */
    public function restoreAccount(LoginRequest $request, SecurityCodeService $codes): JsonResponse
    {
        $user = $this->findByCredentials($request);

        if (! $user || ! $user->trashed()) {
            return response()->json(['message' => 'Correo o contraseña incorrectos.'], 401);
        }

        if (! $user->deletedBySelf() || ! $user->isRestorable()) {
            return $this->trashedAccountResponse($user);
        }

        try {
            $sent = $codes->send($user, VerificationCode::RESTORE_ACCOUNT);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json([
            'message' => $sent
                ? 'Te enviamos un código de 6 dígitos a tu correo. Escríbelo para recuperar tu cuenta.'
                : 'Ya te enviamos un código hace menos de un minuto. Revisa tu correo (también el spam).',
            'code_required' => true,
            'email' => $user->email,
        ], 202);
    }

    /** Recuperar una cuenta eliminada, paso 2: el código que llegó al correo. */
    public function confirmRestore(Request $request, SecurityCodeService $codes): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], ['code.regex' => 'El código tiene 6 dígitos.']);

        $user = User::onlyTrashed()->where('email', mb_strtolower(trim($data['email'])))->first();

        if (! $user || ! $user->deletedBySelf() || ! $user->isRestorable()
            || ! $codes->verify($user, VerificationCode::RESTORE_ACCOUNT, $data['code'])) {
            return response()->json([
                'message' => 'Los datos enviados no son válidos.',
                'errors' => ['code' => ['El código no es válido o ya venció. Pide uno nuevo.']],
            ], 422);
        }

        $user->restoreFromTrash();
        $user->forceFill(['last_access_at' => now()])->save();
        $user->notify(new AppNotification('Cuenta recuperada', 'Tu cuenta y todos tus datos fueron restaurados.', 'success'));
        PasswordRecoveryController::alert($user, SecurityAlertMail::ACCOUNT_RESTORED);

        return $this->authenticated($request, $user, $request->boolean('remember', false), 'Cuenta recuperada. Bienvenido de nuevo...');
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => (new UserResource($user))->resolve(),
            'settings' => $user->settingsOrDefault()->toGroupedArray(),
        ]);
    }

    /** Busca el usuario (incluidas cuentas en la papelera) y valida la contraseña. */
    private function findByCredentials(Request $request): ?User
    {
        $user = User::withTrashed()->where('email', $request->input('email'))->first();

        return $user && Hash::check((string) $request->input('password'), $user->password) ? $user : null;
    }

    private function trashedAccountResponse(User $user): JsonResponse
    {
        if (! $user->isRestorable()) {
            // Plazo vencido: a efectos prácticos la cuenta ya no existe
            return response()->json(['message' => 'Correo o contraseña incorrectos.'], 401);
        }

        if (! $user->deletedBySelf()) {
            return response()->json([
                'message' => 'Tu cuenta fue eliminada por un administrador. Comunícate con soporte para recuperarla.',
            ], 403);
        }

        return response()->json([
            'message' => 'Esta cuenta fue eliminada el '.$user->deleted_at->translatedFormat('j \d\e F').
                '. Puedes recuperarla con todos tus datos hasta el '.$user->restorableUntil()->translatedFormat('j \d\e F \d\e Y').'.',
            'restorable' => true,
            'restorable_until' => $user->restorableUntil()->toIso8601String(),
        ], 409);
    }

    private function authenticated(Request $request, User $user, bool $remember, string $message, int $status = 200): JsonResponse
    {
        $payload = [
            'message' => $message,
            'data' => (new UserResource($user))->resolve(),
            'redirect' => route($user->homeRoute()),
        ];

        if ($request->hasSession()) {
            Auth::guard('web')->login($user, $remember);
            $request->session()->regenerate();
        } else {
            $payload['token_type'] = 'Bearer';
            $payload['token'] = $user->createToken($request->input('device_name', 'api-client'))->plainTextToken;
        }

        return response()->json($payload, $status);
    }
}
