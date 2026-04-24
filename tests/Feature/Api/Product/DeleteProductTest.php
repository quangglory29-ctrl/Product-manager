<?php

namespace Tests\Feature\Api\Product;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeleteProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_delete_a_product(): void
    {
        Storage::fake('product_uploads');
        Storage::disk('product_uploads')->put('delete-me.jpg', 'delete image');

        $product = Product::factory()->create([
            'image' => 'uploads/delete-me.jpg',
        ]);

        $response = $this->deleteJson("/api/v1/en/products/{$product->id}");

        $response->assertNoContent();

        $this->assertSoftDeleted('products', [
            'id' => $product->id,
        ]);

        Storage::disk('product_uploads')->assertMissing('delete-me.jpg');
    }
}
