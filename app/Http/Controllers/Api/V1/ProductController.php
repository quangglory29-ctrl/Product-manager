<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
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

        try {
            $imagePath = null;

            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $fileName = time().'_'.$file->getClientOriginalName();
                $file->move(public_path('uploads'), $fileName);
                $imagePath = 'uploads/'.$fileName;
            }

            $product = Product::create([
                'name' => $request->string('name')->toString(),
                'code' => $request->string('code')->toString(),
                'price' => $request->input('price'),
                'color' => $request->string('color')->toString(),
                'image' => $imagePath,
                'currency' => $request->string('currency')->toString(),
                'description' => $request->input('description'),
            ]);

            DB::commit();

            return response()->json([
                'data' => new ProductResource($product),
                'message' => 'Product created successfully',
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'error' => [
                    'code' => 'PRODUCT_CREATE_FAILED',
                    'message' => 'Failed to create product',
                ],
            ], 500);
        }
    }

    public function show(string $id)
    {
        //
    }

    public function update(\Illuminate\Http\Request $request, string $id)
    {
        //
    }

    public function destroy(string $id)
    {
        //
    }
}
