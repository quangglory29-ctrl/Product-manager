<?php

namespace Tests\Feature\Api\Product;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_create_a_product(): void
    {
        $payload = [
            'name' => 'iPhone 15',
            'code' => 'IP15-001',
            'price' => 1000,
            'color' => '#000000',
            'currency' => 'USD',
            'description' => 'Test description',
        ];

        $response = $this->postJson('/api/v1/en/products', $payload);

        $response
            ->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'code',
                    'price',
                    'color',
                    'image',
                    'image_url',
                    'currency',
                    'description',
                    'created_at',
                    'updated_at',
                ],
                'message',
            ])
            ->assertJsonPath('data.name', 'iPhone 15')
            ->assertJsonPath('data.code', 'IP15-001');

        $this->assertDatabaseHas('products', [
            'name' => 'iPhone 15',
            'code' => 'IP15-001',
            'currency' => 'USD',
        ]);
    }

    public function test_it_validates_required_fields_when_creating_product(): void
    {
        $response = $this->postJson('/api/v1/en/products', []);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'name',
                'code',
                'price',
                'color',
                'currency',
            ]);
    }

    public function test_it_can_create_a_product_with_an_uploaded_image(): void
    {
        Storage::fake('product_uploads');

        $response = $this->post('/api/v1/en/products', [
            'name' => 'iPhone 15',
            'code' => 'IP15-IMAGE',
            'price' => 1000,
            'color' => '#000000',
            'currency' => 'USD',
            'description' => 'Test description',
            'image' => UploadedFile::fake()->image('product.jpg'),
        ], [
            'Accept' => 'application/json',
        ]);

        $response
            ->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'code',
                    'price',
                    'color',
                    'image',
                    'image_url',
                    'currency',
                    'description',
                    'created_at',
                    'updated_at',
                ],
                'message',
            ]);

        $imagePath = $response->json('data.image');

        $this->assertNotNull($imagePath);
        $this->assertNotNull($response->json('data.image_url'));
        $this->assertStringStartsWith('uploads/', $imagePath);
        Storage::disk('product_uploads')->assertExists(str_replace('uploads/', '', $imagePath));

        $this->assertDatabaseHas('products', [
            'code' => 'IP15-IMAGE',
            'image' => $imagePath,
        ]);
    }
}
