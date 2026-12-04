<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VerificationCode;
use App\Notifications\AppNotification;
use App\Services\SecurityCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * "Continuar con Google" (OAuth 2.0 / OpenID Connect) sin librerías extra:
 *  1) /auth/google            -> redirige a Google con un "state" aleatorio (protege contra CSRF)
 *  2) /auth/google/callback   -> Google devuelve un código; se cambia por un token y se leen
 *                                el correo (verificado) y el nombre del usuario.
 * Si el correo ya tiene cuenta se inicia sesión; si no, se crea una cuenta nueva vacía.
 */
class GoogleAuthController extends Controller
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(Request $request): RedirectResponse
    {
        if (! self::enabled()) {
            return redirect()->route('login')->with('status_error', 'El inicio de sesión con Google no está configurado en este servidor.');
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        return redirect()->away(self::AUTH_URL.'?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]));
    }

    public function callback(Request $request, SecurityCodeService $codes): RedirectResponse
    {
        $expected = $request->session()->pull('google_oauth_state');
        if (! self::enabled() || ! $expected || ! hash_equals($expected, (string) $request->query('state'))) {
            return $this->fail('La solicitud de Google no es válida o expiró. Inténtalo de nuevo.');
        }
        if ($request->filled('error') || ! $request->filled('code')) {
            return $this->fail('Se canceló el inicio de sesión con Google.');
        }

        try {
            $token = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
                'code' => $request->query('code'),
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ])->throw()->json('access_token');

            $profile = Http::withToken($token)->timeout(15)->get(self::USERINFO_URL)->throw()->json();
        } catch (Throwable $e) {
            Log::warning('Google OAuth: '.$e->getMessage());

            return $this->fail('No se pudo conectar con Google. Inténtalo de nuevo.');
        }

        $email = mb_strtolower((string) ($profile['email'] ?? ''));
        $googleId = (string) ($profile['sub'] ?? '');
        if (! $googleId || ! $email || ! ($profile['email_verified'] ?? false)) {
            return $this->fail('Tu cuenta de Google no tiene un correo verificado.');
        }

        $user = User::withTrashed()->where('google_id', $googleId)->first()
            ?? User::withTrashed()->where('email', $email)->first();

        // Cuenta en la papelera: Google confirma la identidad y además se pide el código del correo
        if ($user?->trashed()) {
            if (! $user->deletedBySelf() || ! $user->isRestorable()) {
                return $this->fail($user->isRestorable()
                    ? 'Tu cuenta fue eliminada por un administrador. Comunícate con soporte para recuperarla.'
                    : 'Esta cuenta ya no existe.');
            }
            try {
                $codes->send($user, VerificationCode::RESTORE_ACCOUNT);
            } catch (RuntimeException $e) {
                return $this->fail($e->getMessage());
            }

            return redirect()->route('login')
                ->with('restore_email', $user->email)
                ->with('status_info', 'Tu cuenta está eliminada. Te enviamos un código de 6 dígitos a tu correo para recuperarla.');
        }

        if ($user?->is_blocked) {
            return $this->fail('Tu cuenta ha sido suspendida por un administrador.');
        }

        if (! $user) {
            $user = DB::transaction(function () use ($profile, $email, $googleId) {
                $name = trim(preg_replace('/[^\pL\s\'\-]/u', '', (string) ($profile['name'] ?? '')));
                $user = User::create([
                    'name' => $name !== '' ? mb_substr($name, 0, 100) : Str::before($email, '@'),
                    'email' => $email,
                    'password' => Str::password(32), // no la conoce nadie; puede crear una con "¿Olvidaste tu contraseña?"
                ]);
                $user->forceFill(['google_id' => $googleId, 'email_verified_at' => now()])->save();
                $user->settingsOrDefault();
                $user->notify(new AppNotification('Bienvenido a LukApp', 'Tu panel financiero ya está listo. Empieza registrando tu primer movimiento.', 'info'));

                return $user;
            });
        } elseif (! $user->google_id) {
            $user->forceFill(['google_id' => $googleId])->save(); // vincula la cuenta existente
        }

        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();
        $user->forceFill(['last_access_at' => now()])->save();

        return redirect()->route($user->homeRoute());
    }

    private function redirectUri(): string
    {
        return config('services.google.redirect') ?: route('google.callback');
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('status_error', $message);
    }
}
