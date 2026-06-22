<?php

namespace App\Http\Controllers\Api\Shop;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartItemResource;
use App\Models\Product;
use App\Services\Cart\CartService;
use App\Models\CartItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartService $cartService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->payload($request));
    }

    public function store(Request $request, string $locale, Product $product): JsonResponse
    {
        $this->cartService->add($request->user(), $product);

        return response()->json($this->payload($request));
    }

    public function destroy(Request $request, string $locale, Product $product): JsonResponse
    {
        $this->cartService->remove($request->user(), $product);

        return response()->json($this->payload($request));
    }

    public function update(Request $request, string $locale, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $this->cartService->updateQuantity($request->user(), $product, (int) $validated['quantity']);

        return response()->json($this->payload($request));
    }

    public function empty(Request $request): JsonResponse
    {
        $this->cartService->empty($request->user());

        return response()->json($this->payload($request));
    }

    private function payload(Request $request): array
    {
        $summary = $this->cartService->summary($request->user());

        return [
            'message' => 'Cart updated successfully.',
            'data' => CartItemResource::collection($summary['items']),
            'count' => $summary['count'],
            'subtotal' => $summary['subtotal'],
            'currency' => $summary['currency'],
        ];
    }
}

