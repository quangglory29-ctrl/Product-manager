<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Js;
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

            Return response()->json([
                'message' => 'Products retrieved successfully.',
                'data' => ProductResource::collection($products),
            ], 200);

       } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while fetching products.',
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

            $product = Product::query()->create($data);

            DB::commit();

            return response()->json([
                'message' => 'Product created successfully.',
                'data' => new ProductResource($product),
            ], 201);


        } catch (\Exception $e) {
            DB::rollBack();
            if ($newImgPath !== null) {
                $this->productImageService->delete($newImgPath);
            }

            return response()->json([
                'message' => 'An error occurred while creating the product.',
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
            }

            $product->update($data);

            if ($newImgPath !== null && $oldImgPath !== null) {
                DB::afterCommit(function () use ($oldImgPath) {
                    $this->productImageService->delete($oldImgPath);
                });
            }
    
            DB::commit();

            return response()->json([
                'message' => 'Product updated successfully.',
                'data' => new ProductResource($product),
            ], 200);


        } catch (\Exception $e) {
            DB::rollBack();
            if ($newImgPath !== null) {
                $this->productImageService->delete($newImgPath);
            }
            return response()->json([
                'message' => 'An error occurred while updating the product.',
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
            'message' => 'Product deleted successfully.',
        ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'An error occurred while deleting the product.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
