<?php

namespace App\Services;

use App\Mail\SecurityCodeMail;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

/**
 * Genera, envía y valida los códigos de 6 dígitos que llegan al correo.
 * - Solo se guarda el hash del código (si alguien ve la base, no ve el código).
 * - Vence a los 15 minutos, admite 5 intentos y se usa una sola vez.
 * - No se reenvía más de un código por minuto.
 */
class SecurityCodeService
{
    /**
     * Envía un código nuevo. Devuelve false si ya se envió uno hace menos de un minuto.
     *
     * @throws RuntimeException si el correo no se pudo enviar
     */
    public function send(User $user, string $purpose): bool
    {
        $recent = VerificationCode::query()
            ->where('user_id', $user->id)->where('purpose', $purpose)
            ->where('created_at', '>', now()->subSeconds(VerificationCode::RESEND_SECONDS))
            ->exists();
        if ($recent) {
            return false;
        }

        // Los códigos anteriores dejan de servir
        VerificationCode::query()->where('user_id', $user->id)->where('purpose', $purpose)
            ->whereNull('consumed_at')->update(['consumed_at' => now()]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $record = VerificationCode::create([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(VerificationCode::TTL_MINUTES),
        ]);

        try {
            Mail::to($user->email)->send(new SecurityCodeMail($user, $code, $purpose));
        } catch (Throwable $e) {
            $record->delete();
            Log::error('No se pudo enviar el código de seguridad: '.$e->getMessage());
            throw new RuntimeException('No se pudo enviar el correo con el código. Intenta de nuevo en unos minutos.');
        }

        return true;
    }

    /** Valida el código. Cada intento fallido cuenta; al acertar, el código queda usado. */
    public function verify(User $user, string $purpose, string $code): bool
    {
        $record = VerificationCode::query()->active()
            ->where('user_id', $user->id)->where('purpose', $purpose)
            ->latest('id')->first();

        if (! $record) {
            return false;
        }

        if (! Hash::check(preg_replace('/\D/', '', $code), $record->code_hash)) {
            $record->increment('attempts');

            return false;
        }

        $record->forceFill(['consumed_at' => now()])->save();

        return true;
    }
}
