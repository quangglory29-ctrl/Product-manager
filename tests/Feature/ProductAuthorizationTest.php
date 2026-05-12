<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_create_update_delete_and_view_products(): void
    {
        $admin = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $admin->assignRole('Admin');

        $product = Product::create([
            'name' => 'Product A',
            'code' => 'PRD-AUTH-001',
            'price' => 100000,
            'color' => 'Red',
            'currency' => 'VND',
        ]);

        $this->asApiUser($admin)
            ->getJson('/api/V1/vi/products')
            ->assertStatus(200);

        $this->asApiUser($admin)
            ->postJson('/api/V1/vi/products', [
                'name' => 'Product B',
                'code' => 'PRD-AUTH-002',
                'price' => 200000,
                'color' => 'Blue',
                'currency' => 'VND',
            ])
            ->assertStatus(201);

        $this->asApiUser($admin)
            ->putJson("/api/V1/vi/products/{$product->id}", [
                'name' => 'Product Updated',
                'code' => 'PRD-AUTH-001',
                'price' => 150000,
                'color' => 'Black',
                'currency' => 'USD',
            ])
            ->assertStatus(200);

        $this->asApiUser($admin)
            ->deleteJson("/api/V1/vi/products/{$product->id}")
            ->assertStatus(200);
    }

    public function test_manager_cannot_delete_product(): void
    {
        $manager = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $manager->assignRole('Manager');

        $product = Product::create([
            'name' => 'Product A',
            'code' => 'PRD-MANAGER-001',
            'price' => 100000,
            'color' => 'Red',
            'currency' => 'VND',
        ]);

        $this->asApiUser($manager)
            ->deleteJson("/api/V1/vi/products/{$product->id}")
            ->assertStatus(403);
    }

    public function test_user_can_view_but_cannot_create_product(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $user->assignRole('User');

        $this->asApiUser($user)
            ->getJson('/api/V1/vi/products')
            ->assertStatus(200);

        $this->asApiUser($user)
            ->postJson('/api/V1/vi/products', [
                'name' => 'Product C',
                'code' => 'PRD-USER-001',
                'price' => 100000,
                'color' => 'Red',
                'currency' => 'VND',
            ])
            ->assertStatus(403);
    }

    public function test_guest_cannot_access_product_api(): void
    {
        $this->getJson('/api/V1/vi/products')
            ->assertStatus(401);
    }
}


