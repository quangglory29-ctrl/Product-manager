<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductImageService $productImageService,
    ) {}

    public function index(): JsonResponse
    {
        $products = Product::query()
            ->latest('id')
            ->paginate(10);

        return response()->json([
            'data' => ProductResource::collection($products->items()),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        DB::beginTransaction();
        $newImagePath = null;

        try {
            $data = $this->validatedProductData($request->validated());

            if ($request->hasFile('image')) {
                $newImagePath = $this->productImageService->store($request->file('image'));
                $data['image'] = $newImagePath;
            }

            $product = $this->createProduct($data);

            DB::commit();

            return response()->json([
                'data' => new ProductResource($product),
                'message' => 'Product created successfully',
            ], 201);
        } catch (Throwable $e) {
            DB::rollBack();
            $this->productImageService->delete($newImagePath);

            return response()->json([
                'error' => [
                    'code' => 'PRODUCT_CREATE_FAILED',
                    'message' => 'Failed to create product',
                ],
            ], 500);
        }
    }

    public function show(string $locale, Product $product): JsonResponse
    {
        return response()->json([
            'data' => new ProductResource($product),
        ]);
    }

    public function update(UpdateProductRequest $request, string $locale, Product $product): JsonResponse
    {
        DB::beginTransaction();
        $newImagePath = null;
        $oldImagePath = $product->image;

        try {
            $data = $this->validatedProductData($request->validated());

            if ($request->hasFile('image')) {
                $newImagePath = $this->productImageService->store($request->file('image'));
                $data['image'] = $newImagePath;
            }

            if ($newImagePath !== null && $oldImagePath !== null && $oldImagePath !== $newImagePath) {
                DB::afterCommit(function () use ($oldImagePath): void {
                    $this->productImageService->delete($oldImagePath);
                });
            }

            $this->updateProductRecord($product, $data);

            DB::commit();

            return response()->json([
                'data' => new ProductResource($product->fresh()),
                'message' => 'Product updated successfully',
            ]);
        } catch (Throwable $e) {
            DB::rollBack();
            $this->cleanupFailedReplacementUpload($newImagePath, $oldImagePath);

            return response()->json([
                'error' => [
                    'code' => 'PRODUCT_UPDATE_FAILED',
                    'message' => 'Failed to update product',
                ],
            ], 500);
        }
    }

    public function destroy(string $locale, Product $product): JsonResponse
    {
        DB::beginTransaction();
        $imagePath = $product->image;

        try {
            if ($imagePath !== null) {
                DB::afterCommit(function () use ($imagePath): void {
                    $this->productImageService->delete($imagePath);
                });
            }

            $this->deleteProductRecord($product);

            DB::commit();

            return response()->json(null, 204);
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'error' => [
                    'code' => 'PRODUCT_DELETE_FAILED',
                    'message' => 'Failed to delete product',
                ],
            ], 500);
        }
    }

    private function validatedProductData(array $validated): array
    {
        unset($validated['image']);

        return $validated;
    }

    private function cleanupFailedReplacementUpload(?string $newImagePath, ?string $oldImagePath): void
    {
        if ($newImagePath === null || $newImagePath === $oldImagePath) {
            return;
        }

        $this->productImageService->delete($newImagePath);
    }

    protected function createProduct(array $data): Product
    {
        return Product::create($data);
    }

    protected function updateProductRecord(Product $product, array $data): void
    {
        $product->update($data);
    }

    protected function deleteProductRecord(Product $product): void
    {
        $product->delete();
    }
}
