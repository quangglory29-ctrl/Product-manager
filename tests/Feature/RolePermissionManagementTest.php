<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_get_roles_and_permissions(): void
    {
        $admin = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $admin->assignRole('Admin');

        $response = $this->actingAs($admin)
            ->getJson('/api/V1/vi/admin/roles-permissions');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Roles and permissions retrieved successfully.',
            ])
            ->assertJsonStructure([
                'message',
                'data' => [
                    'roles',
                    'permissions',
                ],
            ]);
    }

    public function test_admin_can_sync_permissions_for_role(): void
    {
        $admin = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $admin->assignRole('Admin');

        $response = $this->actingAs($admin)
            ->putJson('/api/V1/vi/admin/roles/Manager/permissions', [
                'permissions' => [
                    'view products',
                    'create product',
                ],
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Role permissions updated successfully.',
                'data' => [
                    'name' => 'Manager',
                ],
            ]);

        $this->assertDatabaseHas('role_has_permissions', [
            'role_id' => 2,
        ]);
    }

    public function test_non_admin_cannot_manage_role_permissions(): void
    {
        $manager = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $manager->assignRole('Manager');

        $response = $this->actingAs($manager)
            ->getJson('/api/V1/vi/admin/roles-permissions');

        $response->assertStatus(403);
    }

    public function test_sync_permissions_requires_existing_permission_names(): void
    {
        $admin = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $admin->assignRole('Admin');

        $response = $this->actingAs($admin)
            ->putJson('/api/V1/vi/admin/roles/Manager/permissions', [
                'permissions' => [
                    'not-exist-permission',
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['permissions.0']);
    }
}
