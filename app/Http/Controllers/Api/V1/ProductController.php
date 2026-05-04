<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Models\Product;
use App\Services\ProductImageService;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\ProductResource;

class ProductController extends Controller
{
    public function __construct(
        private ProductImageService $productImageService
    ){}
    public function index():JsonResponse
    {
       try{
            $products = Product::query()
                ->latest('id')
                ->paginate(10);

            return response()->json([
                'message' => __('products.api.retrieved'),
                'data' => ProductResource::collection($products->getCollection()),
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                    'from' => $products->firstItem(),
                    'to' => $products->lastItem(),
                ],
            ], 200);

       } catch (\Exception $e) {
            return response()->json([
                'message' => __('products.api.fetch_error'),
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request , string $locale):JsonResponse
    {
        $newImgPath = null;

        DB::beginTransaction();
        try{
            $data = $request->validated();

            unset($data['image']);

            if($request->hasFile('image')) {
                $newImgPath = $this->productImageService->store($request->file('image'));
                $data['image'] = $newImgPath;
            }

            if (empty($data['code'])) {
                $data['code'] = $this->generateUniqueProductCode();
            }

            $product = Product::query()->create($data);

            DB::commit();

            return response()->json([
                'message' => __('products.api.created'),
                'data' => new ProductResource($product),
            ], 201);


        } catch (\Exception $e) {
            DB::rollBack();
            if ($newImgPath !== null) {
                $this->productImageService->delete($newImgPath);
            }

            return response()->json([
                'message' => __('products.api.create_error'),
                'error' => $e->getMessage(),
            ], 500);
        }

    }

    /**
     * Display the specified resource.
     */
    public function show(string $locale, Product $product):JsonResponse
    {
        return response()->json([
            'data' => new ProductResource($product), 
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, string $locale, Product $product)
    {
        $newImgPath = null;
        $oldImgPath = $product->image;
        DB::beginTransaction();
        try{
            $data = $request->validated();

            unset($data['image']);

            if($request->hasFile('image')) {
                $newImgPath = $this->productImageService->store($request->file('image'));
                $data['image'] = $newImgPath;
            } elseif ($request->input('remove_image') === '1') {
                $data['image'] = null;
                if ($oldImgPath) {
                    $this->productImageService->delete($oldImgPath);
                    $oldImgPath = null; // Prevent double delete in afterCommit
                }
            }

            $product->update($data);

            if ($newImgPath !== null && $oldImgPath !== null) {
                DB::afterCommit(function () use ($oldImgPath) {
                    $this->productImageService->delete($oldImgPath);
                });
            }
    
            DB::commit();

            return response()->json([
                'message' => __('products.api.updated'),
                'data' => new ProductResource($product),
            ], 200);


        } catch (\Exception $e) {
            DB::rollBack();
            if ($newImgPath !== null) {
                $this->productImageService->delete($newImgPath);
            }
            return response()->json([
                'message' => __('products.api.update_error'),
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $locale, Product $product):JsonResponse
    {
        DB::beginTransaction();
        $imgPath = $product->image;
        try{

        $product->delete();

        if ($imgPath !== null) {
            DB::afterCommit(function () use ($imgPath) {
                $this->productImageService->delete($imgPath);
            });
        }

        DB::commit();

        return response()->json([
            'message' => __('products.api.deleted'),
        ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => __('products.api.delete_error'),
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    private function generateUniqueProductCode(): string
    {
        do {
            $code = 'PRD-' . strtoupper(bin2hex(random_bytes(4)));
        } while (Product::where('code', $code)->exists());

        return $code;
    }
}
