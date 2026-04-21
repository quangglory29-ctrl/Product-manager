<?php

namespace Tests\Feature\Api\Product;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_list_products_with_pagination(): void
    {
        Product::factory()->count(15)->create();

        $response = $this->getJson('/api/v1/en/products');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'data',
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ])
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 15);

        $this->assertCount(10, $response->json('data'));
    }
}
