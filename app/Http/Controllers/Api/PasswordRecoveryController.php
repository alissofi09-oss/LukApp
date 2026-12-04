<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\SecurityAlertMail;
use App\Models\User;
use App\Models\VerificationCode;
use App\Services\SecurityCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Throwable;

/**
 * "¿Olvidaste tu contraseña?" en dos pasos:
 *  1) POST /api/auth/forgot-password  { email }  -> llega un código de 6 dígitos al correo
 *  2) POST /api/auth/reset-password   { email, code, password, password_confirmation }
 */
class PasswordRecoveryController extends Controller
{
    private const GENERIC_SENT = 'Si el correo está registrado, te enviamos un código de 6 dígitos. Revisa tu bandeja de entrada y el spam.';

    public function forgot(Request $request, SecurityCodeService $codes): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email:rfc', 'max:255']]);
        $user = User::where('email', mb_strtolower(trim($data['email'])))->first();

        // Misma respuesta exista o no el correo (no revela qué cuentas existen)
        if ($user && ! $user->is_blocked) {
            try {
                $codes->send($user, VerificationCode::PASSWORD_RESET);
            } catch (RuntimeException $e) {
                return response()->json(['message' => $e->getMessage()], 503);
            }
        }

        return response()->json(['message' => self::GENERIC_SENT]);
    }

    public function reset(Request $request, SecurityCodeService $codes): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'code.regex' => 'El código tiene 6 dígitos.',
        ]);

        $user = User::where('email', mb_strtolower(trim($data['email'])))->first();

        if (! $user || ! $codes->verify($user, VerificationCode::PASSWORD_RESET, $data['code'])) {
            return response()->json([
                'message' => 'Los datos enviados no son válidos.',
                'errors' => ['code' => ['El código no es válido o ya venció. Pide uno nuevo.']],
            ], 422);
        }

        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();

        // Se cierran todas las sesiones y tokens: quien tuviera acceso con la clave anterior queda fuera
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        self::alert($user, SecurityAlertMail::PASSWORD_CHANGED);

        return response()->json(['message' => 'Contraseña restablecida. Ya puedes iniciar sesión con la nueva.']);
    }

    /** Aviso por correo "si no fuiste tú..." (si el correo falla, no se interrumpe la acción). */
    public static function alert(User $user, string $event): void
    {
        try {
            Mail::to($user->email)->send(new SecurityAlertMail($user, $event));
        } catch (Throwable) {
            // El aviso es informativo; la acción ya se completó
        }
    }
}
