<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_cannot_access_me_api(): void
    {
        $this->getJson('/api/V1/vi/me')->assertStatus(401);
    }

    public function test_authenticated_user_can_get_profile_with_roles_and_permissions(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $user->assignRole('Manager');

        $response = $this->actingAs($user)
            ->getJson('/api/V1/vi/me');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Current user retrieved successfully.',
                'data' => [
                    'id' => $user->id,
                    'email' => $user->email,
                ],
            ])
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'name',
                    'email',
                    'roles',
                    'permissions',
                ],
            ]);
    }
}
