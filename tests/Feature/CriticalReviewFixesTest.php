<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Correcciones de la revisión crítica (perfil, metas, admin, papelera, vistas). */
class CriticalReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_names_with_hyphen_or_apostrophe_are_valid_but_digits_are_not(): void
    {
        $base = ['phone' => '3001234567', 'password' => 'secreto1', 'password_confirmation' => 'secreto1'];

        $this->postJson('/api/auth/register', $base + ['name' => "Ana-María O'Neill", 'email' => 'a@example.com'])->assertCreated();
        $this->postJson('/api/auth/register', $base + ['name' => 'Ana 2', 'email' => 'b@example.com'])
            ->assertStatus(422)->assertJsonValidationErrors(['name']);
        $this->postJson('/api/auth/register', $base + ['name' => "--'", 'email' => 'c@example.com'])
            ->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_old_account_without_phone_can_still_update_profile(): void
    {
        $this->apiUser(['phone' => null]);

        $this->putJson('/api/profile', ['name' => 'Cuenta Antigua', 'occupation' => 'Docente'])
            ->assertOk()->assertJsonPath('data.name', 'Cuenta Antigua');
    }

    public function test_account_with_phone_cannot_remove_it(): void
    {
        $this->apiUser(['phone' => '+57 300 111 2222']);

        $this->putJson('/api/profile', ['name' => 'Laura', 'phone' => ''])
            ->assertStatus(422)->assertJsonValidationErrors(['phone']);
    }

    public function test_goal_deadline_cannot_be_in_the_past(): void
    {
        $user = $this->apiUser();

        $this->postJson('/api/goals', ['name' => 'Viaje', 'target' => 1000, 'deadline' => now()->subDay()->format('Y-m-d')])
            ->assertStatus(422)->assertJsonPath('errors.deadline.0', 'La fecha límite no puede estar en el pasado.');

        $this->postJson('/api/goals', ['name' => 'Viaje', 'target' => 1000, 'deadline' => now()->format('Y-m-d')])
            ->assertCreated();

        // Una meta antigua que ya venció se puede seguir editando sin cambiar su fecha
        $old = $user->goals()->create(['name' => 'Antigua', 'target' => 500, 'deadline' => now()->subMonth()]);
        $this->putJson("/api/goals/{$old->id}", ['name' => 'Antigua editada', 'target' => 600, 'deadline' => $old->deadline->format('Y-m-d')])
            ->assertOk();
    }

    public function test_admin_can_reset_a_forgotten_password(): void
    {
        $user = User::factory()->create(['email' => 'olvido@example.com', 'password' => 'vieja123']);
        $user->createToken('postman');
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->apiAdmin();
        $temporary = $this->putJson("/api/admin/users/{$user->id}/password")
            ->assertOk()->assertJsonStructure(['message', 'temporary_password'])->json('temporary_password');

        $this->assertSame(10, strlen($temporary));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/auth/login', ['email' => 'olvido@example.com', 'password' => 'vieja123'])->assertStatus(401);
        $this->postJson('/api/auth/login', ['email' => 'olvido@example.com', 'password' => $temporary])->assertOk();
    }

    public function test_regular_user_cannot_reset_passwords(): void
    {
        $other = User::factory()->create();
        $this->apiUser();

        $this->putJson("/api/admin/users/{$other->id}/password")->assertForbidden();
    }

    public function test_expired_trash_is_purged_when_admin_opens_users(): void
    {
        $expired = User::factory()->create();
        $expired->moveToTrash();
        $expired->forceFill(['deleted_at' => now()->subDays(User::RESTORE_GRACE_DAYS + 1)])->saveQuietly();

        $recent = User::factory()->create();
        $recent->moveToTrash();

        $this->apiAdmin();
        $this->getJson('/api/admin/users/summary')->assertOk()->assertJsonPath('data.trashed', 1);

        $this->assertNull(User::withTrashed()->find($expired->id));
        $this->assertNotNull(User::withTrashed()->find($recent->id));
    }

    public function test_initials_use_first_name_and_last_surname(): void
    {
        $this->assertSame('DG', (new User(['name' => 'Daniel Gutiérrez']))->initials());
        $this->assertSame('AP', (new User(['name' => 'Alisson Sofía Plazas']))->initials());
        $this->assertSame('JA', (new User(['name' => 'jack']))->initials());
    }

    public function test_panel_shows_role_instead_of_fake_plan(): void
    {
        $user = User::factory()->create(['name' => 'Daniel Gutiérrez', 'plan' => 'Premium']);
        $user->settingsOrDefault();

        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertSee('>Usuario<', false)->assertDontSee('>Premium<', false)->assertDontSee('badge-pro', false)
            ->assertSee('>DG<', false);
    }

    public function test_settings_page_has_no_fake_options(): void
    {
        $user = User::factory()->create();
        $user->settingsOrDefault();

        $this->actingAs($user)->get('/configuracion')->assertOk()
            ->assertDontSee('btnToggle2FA', false)
            ->assertDontSee('name="notif_email"', false)
            ->assertSee('name="currency"', false)
            ->assertSee('name="language"', false);
    }

    public function test_page_receives_currency_and_language_preferences(): void
    {
        $user = User::factory()->create();
        $user->settingsOrDefault()->update(['currency' => 'USD', 'language' => 'en']);

        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertSee('"prefs":{"currency":"USD","language":"en"}', false)
            ->assertSee('<html lang="en">', false);
    }

    public function test_english_users_get_english_validation_and_month_labels(): void
    {
        $user = $this->apiUser();
        $user->settingsOrDefault()->update(['language' => 'en']);

        $this->postJson('/api/goals', ['target' => 100])
            ->assertStatus(422)->assertJsonPath('errors.name.0', 'The name field is required.');

        $data = $this->getJson('/api/statistics')->assertOk()->json('data');
        $this->assertContains(now()->locale('en')->translatedFormat('M'), collect($data['monthlyData'])->pluck('label')->all());
        $this->assertContains(now()->locale('en')->translatedFormat('D'), collect($data['dailyData'])->pluck('label')->all());
    }

    public function test_notifications_use_the_user_currency(): void
    {
        $this->assertSame('$ 1.500.000', \App\Notifications\AppNotification::money(1500000));
        $this->assertSame('US$ 1,500.50', \App\Notifications\AppNotification::money(1500.5, 'USD'));
        $this->assertSame('€ 1.500,50', \App\Notifications\AppNotification::money(1500.5, 'EUR'));
    }

    public function test_initial_savings_cannot_exceed_the_target(): void
    {
        $this->apiUser();

        $this->postJson('/api/goals', ['name' => 'Moto', 'target' => 100000, 'saved' => 500000])
            ->assertStatus(422)->assertJsonPath('errors.saved.0', 'El ahorro actual no puede ser mayor que el monto objetivo.');
        $this->postJson('/api/goals', ['name' => 'Moto', 'target' => 100000, 'saved' => 100000])->assertCreated();
    }

    public function test_goal_icon_must_be_an_emoji(): void
    {
        $this->apiUser();

        $this->postJson('/api/goals', ['name' => 'Moto', 'target' => 1000, 'icon' => '🧑‍💻'])->assertCreated()
            ->assertJsonPath('data.icon', '🧑‍💻');
        $this->postJson('/api/goals', ['name' => 'Moto', 'target' => 1000, 'icon' => 'hola'])
            ->assertStatus(422)->assertJsonPath('errors.icon.0', 'El ícono debe ser un emoji.');
    }
}
