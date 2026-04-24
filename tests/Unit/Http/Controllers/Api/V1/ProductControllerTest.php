<?php

namespace Tests\Unit\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Product;
use App\Services\ProductImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Mockery;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_store_cleans_up_uploaded_image_when_database_write_fails(): void
    {
        $imageService = Mockery::mock(ProductImageService::class);
        $imageService->shouldReceive('store')->once()->andReturn('uploads/new-product.jpg');
        $imageService->shouldReceive('delete')->once()->with('uploads/new-product.jpg');

        $request = Mockery::mock(StoreProductRequest::class);
        $request->shouldReceive('validated')->once()->andReturn([
            'name' => 'iPhone 15',
            'code' => 'IP15-FAIL',
            'price' => 1000,
            'color' => '#000000',
            'currency' => 'USD',
            'description' => 'Test description',
        ]);
        $request->shouldReceive('hasFile')->once()->with('image')->andReturn(true);
        $request->shouldReceive('file')->once()->with('image')->andReturn(
            UploadedFile::fake()->image('product.jpg'),
        );

        $controller = Mockery::mock(ProductController::class, [$imageService])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $controller->shouldReceive('createProduct')
            ->once()
            ->andThrow(new \RuntimeException('Database write failed'));

        $response = $controller->store($request);

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame('PRODUCT_CREATE_FAILED', $response->getData(true)['error']['code']);
    }

    public function test_update_cleans_up_only_the_new_image_when_database_write_fails(): void
    {
        $imageService = Mockery::mock(ProductImageService::class);
        $imageService->shouldReceive('store')->once()->andReturn('uploads/new-product.png');
        $imageService->shouldReceive('delete')->once()->with('uploads/new-product.png');

        $request = Mockery::mock(UpdateProductRequest::class);
        $request->shouldReceive('validated')->once()->andReturn([
            'name' => 'iPhone 15 Pro',
            'code' => 'IP15-001',
            'price' => 1200,
            'color' => '#111111',
            'currency' => 'USD',
            'description' => 'Updated description',
        ]);
        $request->shouldReceive('hasFile')->once()->with('image')->andReturn(true);
        $request->shouldReceive('file')->once()->with('image')->andReturn(
            UploadedFile::fake()->image('replacement.png'),
        );

        $product = new Product([
            'name' => 'iPhone 15',
            'code' => 'IP15-001',
            'price' => 1000,
            'color' => '#000000',
            'currency' => 'USD',
            'image' => 'uploads/existing-product.jpg',
        ]);

        $controller = Mockery::mock(ProductController::class, [$imageService])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $controller->shouldReceive('updateProductRecord')
            ->once()
            ->with($product, Mockery::type('array'))
            ->andThrow(new \RuntimeException('Database write failed'));

        $response = $controller->update($request, 'en', $product);

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame('PRODUCT_UPDATE_FAILED', $response->getData(true)['error']['code']);
    }
}
