<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_assign_role_to_user(): void
    {
        $admin = User::factory()->admin()->create([
            'email_verified_at' => now(),
        ]);

        $targetUser = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $admin->assignRole('Admin');

        $response = $this->asApiUser($admin)
            ->putJson("/api/vi/admin/users/{$targetUser->id}/role", [
                'role' => 'Manager',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => __('admin.user_role_updated'),
                'data' => [
                    'id' => $targetUser->id,
                    'email' => $targetUser->email,
                ],
            ]);

        $this->assertTrue($targetUser->fresh()->hasRole('Manager'));
    }

    public function test_non_admin_cannot_assign_role_to_user(): void
    {
        $manager = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $targetUser = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $manager->assignRole('Manager');

        $response = $this->asApiUser($manager)
            ->putJson("/api/vi/admin/users/{$targetUser->id}/role", [
                'role' => 'Admin',
            ]);

        $response->assertStatus(403);
    }

    public function test_assign_role_requires_existing_role(): void
    {
        $admin = User::factory()->admin()->create([
            'email_verified_at' => now(),
        ]);

        $targetUser = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $admin->assignRole('Admin');

        $response = $this->asApiUser($admin)
            ->putJson("/api/vi/admin/users/{$targetUser->id}/role", [
                'role' => 'UnknownRole',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }
}


