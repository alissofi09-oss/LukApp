<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AdminRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Administrador supremo, roles con permisos distintos y cuentas usuario + admin. */
class AdminRolesTest extends TestCase
{
    use RefreshDatabase;

    private function adminWith(string $role): User
    {
        $user = User::factory()->create();
        $user->setAdminRole($role);
        $user->settingsOrDefault();

        return $user;
    }

    public function test_super_admin_names_a_support_admin_who_keeps_their_finances(): void
    {
        $super = $this->adminWith(AdminRoles::SUPER);
        $ana = User::factory()->create(['email' => 'ana@example.com']);
        Sanctum::actingAs($super);

        $this->putJson('/api/admin/team', ['email' => 'ana@example.com', 'admin_role' => 'soporte'])
            ->assertOk()->assertJsonPath('data.admin_role', 'soporte');
        $this->getJson('/api/admin/team')->assertOk()->assertJsonCount(2, 'data')->assertJsonCount(4, 'roles');

        $ana->refresh();
        $this->assertTrue($ana->isAdmin());
        $this->assertSame(1, $ana->notifications()->count());

        // La misma cuenta sigue usando sus finanzas
        Sanctum::actingAs($ana);
        $this->getJson('/api/movements')->assertOk();
        $this->getJson('/api/admin/users')->assertOk();
    }

    public function test_each_role_only_does_what_it_is_allowed_to(): void
    {
        $target = User::factory()->create();

        Sanctum::actingAs($this->adminWith(AdminRoles::SUPPORT));
        $this->putJson("/api/admin/users/{$target->id}/block", ['blocked' => true])->assertOk();
        $this->deleteJson("/api/admin/users/{$target->id}")->assertForbidden();      // soporte no borra
        $this->deleteJson("/api/admin/users/{$target->id}/data")->assertForbidden();
        $this->getJson('/api/admin/stats')->assertForbidden();
        $this->getJson('/api/admin/team')->assertForbidden();

        Sanctum::actingAs($this->adminWith(AdminRoles::ANALYST));
        $this->getJson('/api/admin/stats')->assertOk();
        $this->getJson('/api/admin/users')->assertOk();
        $this->putJson("/api/admin/users/{$target->id}/block", ['blocked' => false])->assertForbidden(); // solo consulta

        Sanctum::actingAs($this->adminWith(AdminRoles::ADMIN));
        $this->deleteJson("/api/admin/users/{$target->id}")->assertOk();
        $this->getJson('/api/admin/team')->assertForbidden(); // solo el supremo maneja el equipo
    }

    public function test_admins_are_protected_from_lower_roles_and_supers_from_everyone(): void
    {
        $support = $this->adminWith(AdminRoles::SUPPORT);
        $super = $this->adminWith(AdminRoles::SUPER);
        $otherSuper = $this->adminWith(AdminRoles::SUPER);

        Sanctum::actingAs($this->adminWith(AdminRoles::ADMIN));
        $this->putJson("/api/admin/users/{$support->id}/block", ['blocked' => true])->assertForbidden();

        Sanctum::actingAs($super);
        $this->putJson("/api/admin/users/{$support->id}/block", ['blocked' => true])->assertOk(); // el supremo sí
        $this->putJson("/api/admin/users/{$otherSuper->id}/block", ['blocked' => true])->assertForbidden();
        $this->putJson("/api/admin/users/{$super->id}/password")->assertForbidden(); // ni a sí mismo
    }

    public function test_there_is_always_one_super_admin_and_nobody_changes_their_own_role(): void
    {
        $super = $this->adminWith(AdminRoles::SUPER);
        Sanctum::actingAs($super);

        $this->putJson('/api/admin/team', ['email' => $super->email, 'admin_role' => null])
            ->assertStatus(422)->assertJsonValidationErrors(['email']);

        $second = $this->adminWith(AdminRoles::SUPER);
        $this->putJson('/api/admin/team', ['email' => $second->email, 'admin_role' => 'admin'])->assertOk();

        // Ahora $super es el único supremo: otro supremo no podría dejarlo sin rol
        Sanctum::actingAs($third = $this->adminWith(AdminRoles::SUPER));
        $this->putJson('/api/admin/team', ['email' => $super->email, 'admin_role' => null])->assertOk();
        $this->putJson('/api/admin/team', ['email' => $third->email, 'admin_role' => null])->assertStatus(422);
        $this->assertFalse($super->fresh()->isAdmin());
    }

    public function test_regular_users_and_removed_admins_lose_the_panel(): void
    {
        $user = User::factory()->create();
        $user->settingsOrDefault();
        $this->actingAs($user)->get('/admin')->assertRedirect('/dashboard');

        $admin = $this->adminWith(AdminRoles::ADMIN);
        $admin->setAdminRole(null);
        Sanctum::actingAs($admin->fresh());
        $this->getJson('/api/admin/users')->assertForbidden();
        $this->getJson('/api/movements')->assertOk();
    }
}
