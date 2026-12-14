<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewers_cannot_mutate_and_managers_cannot_manage_staff(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);
        $this->actingAs($viewer)->getJson('/admin/products')->assertOk();
        $this->postJson('/admin/products', [])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'manager']))->getJson('/admin/staff')->assertForbidden();
        $this->actingAs(User::factory()->create(['active' => false]))->getJson('/admin/data')->assertForbidden();
    }

    public function test_owner_can_create_staff_but_cannot_disable_own_access(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->postJson('/admin/staff', [
            'name' => 'Manager', 'email' => 'manager@example.test', 'password' => 'long-test-password',
            'role' => 'manager', 'active' => true,
        ])->assertOk();
        $this->assertDatabaseHas('users', ['email' => 'manager@example.test', 'role' => 'manager']);
        $this->patchJson('/admin/staff/'.$owner->id, [
            'name' => $owner->name, 'email' => $owner->email, 'role' => 'viewer', 'active' => true,
        ])->assertStatus(422);
    }
}
