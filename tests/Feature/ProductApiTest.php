<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_get_products_in_vi_locale(): void
    {
        // Arrange
        Product::create([
            'name' => 'Sản phẩm A',
            'code' => 'PRD-001',
            'price' => 100000,
            'color' => 'Red',
            'currency' => 'VND',
            'description' => 'Mô tả sản phẩm A',
        ]);

        Product::create([
            'name' => 'Sản phẩm B',
            'code' => 'PRD-002',
            'price' => 200000,
            'color' => 'Blue',
            'currency' => 'USD',
            'description' => 'Mô tả sản phẩm B',
        ]);

        // Act
        $response = $this->asApiUser($this->admin)->getJson('/api/V1/vi/products');

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data',
                'pagination' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                    'from',
                    'to',
                ],
            ]);

        $this->assertCount(2, $response->json('data'));
    }

    public function test_can_get_products_in_en_locale(): void
    {
        // Arrange
        Product::create([
            'name' => 'Product A',
            'code' => 'PRD-003',
            'price' => 150000,
            'color' => 'Black',
            'currency' => 'USD',
            'description' => 'Product description',
        ]);

        // Act
        $response = $this->asApiUser($this->admin)->getJson('/api/V1/en/products');

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data',
                'pagination',
            ]);
    }

    public function test_can_create_product(): void
    {
        // Arrange
        $payload = [
            'name' => 'Sản phẩm mới',
            'code' => 'PRD-NEW-001',
            'price' => 300000,
            'color' => 'Green',
            'currency' => 'VND',
            'description' => 'Đây là sản phẩm mới',
        ];

        // Act
        $response = $this->asApiUser($this->admin)->postJson('/api/V1/vi/products', $payload);

        // Assert
        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data',
            ]);

        $this->assertDatabaseHas('products', [
            'name' => 'Sản phẩm mới',
            'code' => 'PRD-NEW-001',
            'price' => 300000,
            'color' => 'Green',
            'currency' => 'VND',
        ]);
    }

    public function test_can_show_product_detail(): void
    {
        // Arrange
        $product = Product::create([
            'name' => 'Chi tiết sản phẩm',
            'code' => 'PRD-SHOW-001',
            'price' => 120000,
            'color' => 'Yellow',
            'currency' => 'VND',
            'description' => 'Mô tả chi tiết',
        ]);

        // Act
        $response = $this->asApiUser($this->admin)->getJson("/api/V1/vi/products/{$product->id}");

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
            ]);
    }

    public function test_can_update_product(): void
    {
        // Arrange
        $product = Product::create([
            'name' => 'Tên cũ',
            'code' => 'PRD-UPD-001',
            'price' => 100000,
            'color' => 'White',
            'currency' => 'VND',
            'description' => 'Mô tả cũ',
        ]);

        $payload = [
            'name' => 'Tên mới',
            'code' => 'PRD-UPD-001',
            'price' => 250000,
            'color' => 'Black',
            'currency' => 'USD',
            'description' => 'Mô tả mới',
        ];

        // Act
        $response = $this->asApiUser($this->admin)->putJson("/api/V1/vi/products/{$product->id}", $payload);

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data',
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Tên mới',
            'price' => 250000,
            'color' => 'Black',
            'currency' => 'USD',
        ]);
    }

    public function test_can_delete_product(): void
    {
        // Arrange
        $product = Product::create([
            'name' => 'Sản phẩm xóa',
            'code' => 'PRD-DEL-001',
            'price' => 500000,
            'color' => 'Gray',
            'currency' => 'VND',
            'description' => 'Sẽ bị xóa',
        ]);

        // Act
        $response = $this->asApiUser($this->admin)->deleteJson("/api/V1/vi/products/{$product->id}");

        // Assert
        $response->assertStatus(200);

        $this->assertSoftDeleted('products', [
            'id' => $product->id,
        ]);
    }

    public function test_response_message_changes_by_locale(): void
    {
        // Arrange
        Product::create([
            'name' => 'Locale Test',
            'code' => 'PRD-LOC-001',
            'price' => 100000,
            'color' => 'Red',
            'currency' => 'VND',
            'description' => 'Test locale',
        ]);

        // Act
        $viResponse = $this->asApiUser($this->admin)->getJson('/api/V1/vi/products');
        $enResponse = $this->asApiUser($this->admin)->getJson('/api/V1/en/products');

        // Assert
        $viResponse->assertStatus(200);
        $enResponse->assertStatus(200);

        $this->assertNotSame(
            $viResponse->json('message'),
            $enResponse->json('message')
        );
    }

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->admin->assignRole('Admin');
    }

}


