<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Movement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Papelera de movimientos y metas. */
class TrashTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleted_movement_goes_to_trash_and_can_be_restored(): void
    {
        $user = $this->apiUser();
        $movement = Movement::factory()->for($user)->create(['type' => 'gasto', 'amount' => 50000]);

        $this->deleteJson("/api/movements/{$movement->id}")->assertOk();
        $this->getJson('/api/movements')->assertJsonCount(0, 'data');

        $trash = $this->getJson('/api/trash?type=movements')->assertOk();
        $trash->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $movement->id)->assertJsonPath('days', 30);

        $this->putJson("/api/trash/movements/{$movement->id}/restore")->assertOk();
        $this->getJson('/api/movements')->assertJsonCount(1, 'data');
        $this->getJson('/api/trash?type=movements')->assertJsonCount(0, 'data');
    }

    public function test_goal_can_be_deleted_forever_and_trash_emptied(): void
    {
        $user = $this->apiUser();
        $goals = Goal::factory()->count(3)->for($user)->create();
        foreach ($goals as $g) {
            $this->deleteJson("/api/goals/{$g->id}")->assertOk();
        }

        $this->deleteJson("/api/trash/goals/{$goals[0]->id}")->assertOk();
        $this->assertDatabaseMissing('goals', ['id' => $goals[0]->id]);

        $this->deleteJson('/api/trash?type=goals')->assertOk()->assertJsonPath('deleted', 2);
        $this->assertSame(0, Goal::withTrashed()->where('user_id', $user->id)->count());
    }

    public function test_cannot_touch_the_trash_of_another_user(): void
    {
        $other = User::factory()->create();
        $movement = Movement::factory()->for($other)->create();
        $movement->delete();

        $this->apiUser();
        $this->putJson("/api/trash/movements/{$movement->id}/restore")->assertNotFound();
        $this->deleteJson("/api/trash/movements/{$movement->id}")->assertNotFound();
        $this->assertSoftDeleted('movements', ['id' => $movement->id]);
    }

    public function test_items_older_than_30_days_are_purged(): void
    {
        $user = $this->apiUser();
        $old = Movement::factory()->for($user)->create();
        $old->delete();
        $old->forceFill(['deleted_at' => now()->subDays(31)])->saveQuietly();
        $recent = Movement::factory()->for($user)->create();
        $recent->delete();

        $this->getJson('/api/trash?type=movements')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $recent->id);
        $this->assertNull(Movement::withTrashed()->find($old->id));
    }

    public function test_trashed_items_do_not_count_in_totals(): void
    {
        $user = $this->apiUser();
        $this->seedCategories();
        $keep = Movement::factory()->for($user)->create(['type' => 'ingreso', 'amount' => 1000, 'status' => 'completado', 'date' => now()->toDateString()]);
        $trashed = Movement::factory()->for($user)->create(['type' => 'ingreso', 'amount' => 5000, 'status' => 'completado', 'date' => now()->toDateString()]);
        $trashed->delete();

        $this->assertEquals(1000, $this->getJson('/api/dashboard')->assertOk()->json('data.incomes') ?? $this->getJson('/api/dashboard')->json('incomes'));
    }

    public function test_admin_reset_data_deletes_for_real(): void
    {
        $target = User::factory()->create();
        $m = Movement::factory()->for($target)->create();
        $m->delete();
        Movement::factory()->for($target)->create();

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);
        $this->deleteJson("/api/admin/users/{$target->id}/data")->assertOk();

        $this->assertSame(0, Movement::withTrashed()->where('user_id', $target->id)->count());
    }
}
