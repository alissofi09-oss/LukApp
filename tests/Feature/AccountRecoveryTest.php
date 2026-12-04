<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Movement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Qué pasa si una cuenta se elimina por error: papelera, recuperación y purga. */
class AccountRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCategories();
    }

    public function test_self_deleted_account_keeps_data_and_can_be_restored(): void
    {
        $user = $this->apiUser(['email' => 'ana@example.com', 'password' => 'secreto1']);
        Movement::factory()->count(2)->for($user)->create();
        Goal::factory()->for($user)->create();

        $this->deleteJson('/api/profile')->assertOk()->assertJsonStructure(['message', 'restorable_until']);

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertDatabaseCount('movements', 2); // los datos se conservan mientras está en la papelera
        $this->app['auth']->forgetGuards();

        // El login avisa que la cuenta se puede recuperar (no inicia sesión)
        $this->postJson('/api/auth/login', ['email' => 'ana@example.com', 'password' => 'secreto1'])
            ->assertStatus(409)->assertJsonPath('restorable', true);

        // Con contraseña incorrecta no revela nada
        $this->postJson('/api/auth/restore-account', ['email' => 'ana@example.com', 'password' => 'otra-clave'])
            ->assertStatus(401);

        // Con la contraseña correcta NO se recupera todavía: llega un código al correo
        \Illuminate\Support\Facades\Mail::fake();
        $this->postJson('/api/auth/restore-account', ['email' => 'ana@example.com', 'password' => 'secreto1'])
            ->assertStatus(202)->assertJsonPath('code_required', true);
        $this->assertSoftDeleted('users', ['id' => $user->id]);

        $code = null;
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\SecurityCodeMail::class, function ($mail) use (&$code) {
            $code = $mail->code;
            return $mail->hasTo('ana@example.com');
        });

        $this->postJson('/api/auth/restore-account/confirm', ['email' => 'ana@example.com', 'code' => '000000' === $code ? '111111' : '000000'])
            ->assertStatus(422)->assertJsonValidationErrors(['code']);
        $this->postJson('/api/auth/restore-account/confirm', ['email' => 'ana@example.com', 'code' => $code])
            ->assertOk()->assertJsonStructure(['token']);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\SecurityAlertMail::class);

        $this->assertNotSoftDeleted('users', ['id' => $user->id]);
        $this->assertSame(2, $user->fresh()->movements()->count());
        $this->assertSame(1, $user->fresh()->goals()->count());
    }

    public function test_account_cannot_be_restored_after_grace_period(): void
    {
        $user = User::factory()->create(['email' => 'luis@example.com', 'password' => 'secreto1']);
        $user->moveToTrash();
        $this->travel(User::RESTORE_GRACE_DAYS + 1)->days();

        $this->postJson('/api/auth/login', ['email' => 'luis@example.com', 'password' => 'secreto1'])->assertStatus(401);
        $this->postJson('/api/auth/restore-account', ['email' => 'luis@example.com', 'password' => 'secreto1'])->assertStatus(401);

        $this->artisan('lukapp:purge-deleted-accounts')->assertSuccessful();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_purge_keeps_accounts_inside_grace_period(): void
    {
        $user = User::factory()->create();
        Movement::factory()->for($user)->create();
        $user->moveToTrash();

        $this->artisan('lukapp:purge-deleted-accounts')->assertSuccessful();
        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertDatabaseCount('movements', 1);
    }

    public function test_user_deleted_by_admin_cannot_self_restore(): void
    {
        $target = User::factory()->create(['email' => 'eva@example.com', 'password' => 'secreto1']);
        $this->apiAdmin();
        $this->deleteJson("/api/admin/users/{$target->id}")->assertOk();
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/auth/login', ['email' => 'eva@example.com', 'password' => 'secreto1'])->assertForbidden();
        $this->postJson('/api/auth/restore-account', ['email' => 'eva@example.com', 'password' => 'secreto1'])->assertForbidden();
    }

    public function test_admin_trash_restore_and_force_delete(): void
    {
        $target = User::factory()->create(['name' => 'Pedro Ruiz']);
        Movement::factory()->count(3)->for($target)->create();
        $this->apiAdmin();

        $this->deleteJson("/api/admin/users/{$target->id}")->assertOk();
        $this->getJson('/api/admin/users')->assertJsonCount(1, 'data'); // solo queda la cuenta del propio admin
        $this->getJson('/api/admin/users?status=eliminado')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.deleted', true)
            ->assertJsonPath('data.0.movements_count', 3);
        $this->getJson('/api/admin/users/summary')->assertJsonPath('data.trashed', 1)->assertJsonPath('data.total', 1); // la cuenta del admin

        $this->putJson("/api/admin/users/{$target->id}/restore")->assertOk();
        $this->assertNotSoftDeleted('users', ['id' => $target->id]);
        $this->assertSame(3, $target->movements()->count());

        // Borrado definitivo solo desde la papelera
        $this->deleteJson("/api/admin/users/{$target->id}/force")->assertStatus(422);
        $this->deleteJson("/api/admin/users/{$target->id}")->assertOk();
        $this->deleteJson("/api/admin/users/{$target->id}/force")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
        $this->assertDatabaseCount('movements', 0);
    }

    public function test_admin_accounts_cannot_be_restored_or_purged_by_api(): void
    {
        $otherAdmin = User::factory()->admin()->create();
        $this->apiAdmin();

        $this->putJson("/api/admin/users/{$otherAdmin->id}/restore")->assertForbidden();
        $this->deleteJson("/api/admin/users/{$otherAdmin->id}/force")->assertForbidden();
    }
}
