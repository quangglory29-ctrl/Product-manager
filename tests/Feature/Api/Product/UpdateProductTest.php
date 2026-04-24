<?php

namespace Tests\Feature\Api\Product;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UpdateProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_update_a_product(): void
    {
        $product = Product::factory()->create([
            'name' => 'iPhone 15',
            'code' => 'IP15-001',
            'price' => 1000,
            'color' => '#000000',
            'currency' => 'USD',
        ]);

        $response = $this->putJson("/api/v1/en/products/{$product->id}", [
            'name' => 'iPhone 15 Pro',
            'code' => 'IP15-001',
            'price' => 1200,
            'color' => '#111111',
            'currency' => 'USD',
            'description' => 'Updated description',
        ]);

        $response
            ->assertOk()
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
            ])
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.name', 'iPhone 15 Pro');
    }

    public function test_it_can_replace_an_existing_product_image(): void
    {
        Storage::fake('product_uploads');
        Storage::disk('product_uploads')->put('old-image.jpg', 'old image');

        $product = Product::factory()->create([
            'image' => 'uploads/old-image.jpg',
        ]);

        $response = $this->call(
            'POST',
            "/api/v1/en/products/{$product->id}",
            [
                '_method' => 'PUT',
                'name' => $product->name,
                'code' => $product->code,
                'price' => $product->price,
                'color' => $product->color,
                'currency' => $product->currency,
                'description' => 'Updated description',
            ],
            [],
            [
                'image' => UploadedFile::fake()->image('replacement.png'),
            ],
            [
                'HTTP_ACCEPT' => 'application/json',
            ],
        );

        $response->assertOk();

        $newImagePath = $response->json('data.image');

        $this->assertNotSame('uploads/old-image.jpg', $newImagePath);
        $this->assertStringStartsWith('uploads/', $newImagePath);
        $this->assertNotNull($response->json('data.image_url'));

        Storage::disk('product_uploads')->assertMissing('old-image.jpg');
        Storage::disk('product_uploads')->assertExists(str_replace('uploads/', '', $newImagePath));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'image' => $newImagePath,
            'description' => 'Updated description',
        ]);
    }

    public function test_it_keeps_the_existing_image_when_updating_without_a_new_upload(): void
    {
        $product = Product::factory()->create([
            'image' => 'uploads/existing-image.jpg',
        ]);

        $response = $this->putJson("/api/v1/en/products/{$product->id}", [
            'name' => 'iPhone 15 Pro',
            'code' => $product->code,
            'price' => 1200,
            'color' => '#111111',
            'currency' => 'USD',
            'description' => 'Updated description',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.image', 'uploads/existing-image.jpg');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'image' => 'uploads/existing-image.jpg',
        ]);
    }
}
