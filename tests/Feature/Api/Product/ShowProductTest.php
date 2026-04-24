<?php

namespace Tests\Feature\Api\Product;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_show_a_product(): void
    {
        $product = Product::factory()->create([
            'name' => 'iPhone 15',
            'code' => 'IP15-001',
        ]);

        $response = $this->getJson("/api/v1/en/products/{$product->id}");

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
            ->assertJsonPath('data.name', 'iPhone 15')
            ->assertJsonPath('data.code', 'IP15-001');
    }
}
