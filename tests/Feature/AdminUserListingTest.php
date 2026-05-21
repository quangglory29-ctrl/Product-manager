<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserListingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_user_management_list_excludes_super_admin(): void
    {
        $adminRole = Role::query()->where('name', 'Admin')->firstOrFail();

        $actor = User::factory()->admin()->create([
            'email_verified_at' => now(),
        ]);
        $actor->role()->associate($adminRole);
        $actor->save();

        $superAdmin = User::factory()->admin()->create([
            'email_verified_at' => now(),
            'role_id' => null,
        ]);

        $normalAdmin = User::factory()->admin()->create([
            'email_verified_at' => now(),
        ]);
        $normalAdmin->role()->associate($adminRole);
        $normalAdmin->save();

        $response = $this->asApiUser($actor)->getJson('/api/vi/admin/users');

        $response->assertStatus(200);
        $response->assertJsonMissing(['id' => $superAdmin->id]);
        $response->assertJsonFragment(['id' => $normalAdmin->id]);
    }
}
