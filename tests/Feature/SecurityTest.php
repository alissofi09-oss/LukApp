<?php

namespace Tests\Feature;

use App\Mail\SecurityAlertMail;
use App\Mail\SecurityCodeMail;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Recuperación con código por correo, Google, contraseñas fuertes y cabeceras de seguridad. */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function sentCode(string $email): string
    {
        $code = null;
        Mail::assertSent(SecurityCodeMail::class, function (SecurityCodeMail $mail) use ($email, &$code) {
            $code = $mail->code;

            return $mail->hasTo($email);
        });

        return $code;
    }

    public function test_forgot_password_sends_code_and_resets_with_it(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'ana@example.com', 'password' => 'vieja123']);
        $user->createToken('postman');
        DB::table('sessions')->insert(['id' => 's1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->postJson('/api/auth/forgot-password', ['email' => 'ana@example.com'])->assertOk();
        $code = $this->sentCode('ana@example.com');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertNotSame($code, VerificationCode::first()->code_hash, 'El código se guarda cifrado');

        $this->postJson('/api/auth/reset-password', [
            'email' => 'ana@example.com', 'code' => $code, 'password' => 'nueva123', 'password_confirmation' => 'nueva123',
        ])->assertOk();

        $this->assertTrue(password_verify('nueva123', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        Mail::assertSent(SecurityAlertMail::class);

        // El código sirve una sola vez
        $this->postJson('/api/auth/reset-password', [
            'email' => 'ana@example.com', 'code' => $code, 'password' => 'otra1234', 'password_confirmation' => 'otra1234',
        ])->assertStatus(422)->assertJsonValidationErrors(['code']);
    }

    public function test_forgot_password_does_not_reveal_if_email_exists(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'real@example.com']);

        $a = $this->postJson('/api/auth/forgot-password', ['email' => 'real@example.com'])->assertOk()->json('message');
        $b = $this->postJson('/api/auth/forgot-password', ['email' => 'nadie@example.com'])->assertOk()->json('message');

        $this->assertSame($a, $b);
        Mail::assertSentCount(1);
    }

    public function test_code_expires_and_locks_after_five_wrong_attempts(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'eva@example.com']);
        $this->postJson('/api/auth/forgot-password', ['email' => 'eva@example.com']);
        $code = $this->sentCode('eva@example.com');
        $wrong = $code === '123456' ? '654321' : '123456';
        $body = ['email' => 'eva@example.com', 'password' => 'nueva123', 'password_confirmation' => 'nueva123'];

        for ($i = 0; $i < VerificationCode::MAX_ATTEMPTS; $i++) {
            VerificationCode::query()->update(['created_at' => now()->subMinutes(2)]);
            $this->app['cache']->flush(); // evita el límite de peticiones por minuto en la prueba
            $this->postJson('/api/auth/reset-password', $body + ['code' => $wrong])->assertStatus(422);
        }
        $this->app['cache']->flush();
        // Después de 5 intentos fallidos ni el código correcto sirve
        $this->postJson('/api/auth/reset-password', $body + ['code' => $code])->assertStatus(422);

        // Un código vencido tampoco sirve
        Mail::fake();
        VerificationCode::query()->delete();
        $this->postJson('/api/auth/forgot-password', ['email' => 'eva@example.com']);
        $fresh = $this->sentCode('eva@example.com');
        $this->travel(VerificationCode::TTL_MINUTES + 1)->minutes();
        $this->postJson('/api/auth/reset-password', $body + ['code' => $fresh])->assertStatus(422);
    }

    public function test_only_one_code_per_minute(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'leo@example.com']);

        $this->postJson('/api/auth/forgot-password', ['email' => 'leo@example.com']);
        $this->postJson('/api/auth/forgot-password', ['email' => 'leo@example.com']);

        Mail::assertSentCount(1);
    }

    public function test_new_passwords_need_eight_characters_with_letters_and_numbers(): void
    {
        $base = ['name' => 'Ana Pérez', 'phone' => '3001234567'];
        $this->postJson('/api/auth/register', $base + ['email' => 'a@example.com', 'password' => '123456', 'password_confirmation' => '123456'])
            ->assertStatus(422)->assertJsonValidationErrors(['password']);
        $this->postJson('/api/auth/register', $base + ['email' => 'b@example.com', 'password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh'])
            ->assertStatus(422)->assertJsonValidationErrors(['password']);
        $this->postJson('/api/auth/register', $base + ['email' => 'c@example.com', 'password' => 'clave2026', 'password_confirmation' => 'clave2026'])
            ->assertCreated();
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/login')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->getJson('/api/auth/me')->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_google_button_only_when_configured(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);
        $this->get('/login')->assertDontSee('btnGoogleLogin', false);
        $this->get('/auth/google')->assertRedirect('/login');

        config(['services.google.client_id' => 'id-de-prueba', 'services.google.client_secret' => 'secreto-de-prueba']);
        $this->get('/login')->assertSee('btnGoogleLogin', false);
        $redirect = $this->get('/auth/google')->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $redirect);
        $this->assertStringContainsString('state=', $redirect);
    }

    private function fakeGoogle(array $profile): void
    {
        config(['services.google.client_id' => 'id-de-prueba', 'services.google.client_secret' => 'secreto-de-prueba']);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'token-de-prueba']),
            'openidconnect.googleapis.com/*' => Http::response($profile),
        ]);
    }

    public function test_google_creates_a_new_account_or_logs_in_an_existing_one(): void
    {
        $this->fakeGoogle(['sub' => 'g-123', 'email' => 'Nueva@Gmail.com', 'email_verified' => true, 'name' => 'Laura Gómez']);

        $this->withSession(['google_oauth_state' => 'abc'])
            ->get('/auth/google/callback?state=abc&code=xyz')->assertRedirect('/dashboard');

        $user = User::where('email', 'nueva@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('g-123', $user->google_id);
        $this->assertSame('Laura Gómez', $user->name);
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_rejects_a_bad_state_and_unverified_emails(): void
    {
        $this->fakeGoogle(['sub' => 'g-9', 'email' => 'x@gmail.com', 'email_verified' => false, 'name' => 'X']);

        $this->withSession(['google_oauth_state' => 'abc'])
            ->get('/auth/google/callback?state=otro&code=xyz')->assertRedirect('/login');
        $this->withSession(['google_oauth_state' => 'abc'])
            ->get('/auth/google/callback?state=abc&code=xyz')->assertRedirect('/login');

        $this->assertDatabaseMissing('users', ['email' => 'x@gmail.com']);
        $this->assertGuest();
    }

    public function test_google_on_a_deleted_account_asks_for_the_email_code(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'borrada@gmail.com']);
        $user->moveToTrash($user);
        $this->fakeGoogle(['sub' => 'g-7', 'email' => 'borrada@gmail.com', 'email_verified' => true, 'name' => 'Borrada']);

        $this->withSession(['google_oauth_state' => 'abc'])
            ->get('/auth/google/callback?state=abc&code=xyz')
            ->assertRedirect('/login')->assertSessionHas('restore_email', 'borrada@gmail.com');

        $this->assertGuest();
        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $code = $this->sentCode('borrada@gmail.com');

        $this->postJson('/api/auth/restore-account/confirm', ['email' => 'borrada@gmail.com', 'code' => $code])->assertOk();
        $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    }
}
