<?php

namespace App\Http\Controllers\Api\Shop;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request, string $locale): JsonResponse
    {
        return response()->json($this->summary($request));
    }

    public function store(Request $request, string $locale, Product $product): JsonResponse
    {
        $item = CartItem::query()->firstOrNew([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
        ]);

        $item->quantity = max(1, (int) $item->quantity + 1);
        $item->save();

        return response()->json($this->summary($request));
    }

    public function update(Request $request, string $locale, Product $product): JsonResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        CartItem::query()->updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'product_id' => $product->id,
            ],
            ['quantity' => $data['quantity']]
        );

        return response()->json($this->summary($request));
    }

    public function destroy(Request $request, string $locale, Product $product): JsonResponse
    {
        CartItem::query()
            ->where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->delete();

        return response()->json($this->summary($request));
    }

    public function empty(Request $request, string $locale): JsonResponse
    {
        CartItem::query()
            ->where('user_id', $request->user()->id)
            ->delete();

        return response()->json($this->summary($request));
    }

    private function summary(Request $request): array
    {
        $items = CartItem::query()
            ->with('product')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get();

        $subtotal = $items->sum(function (CartItem $item): float {
            return (float) ($item->product?->price ?? 0) * (int) $item->quantity;
        });

        $currency = $items->first()?->product?->currency ?? 'USD';

        return [
            'data' => $items->map(fn (CartItem $item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'line_total' => (float) ($item->product?->price ?? 0) * (int) $item->quantity,
                'product' => $item->product ? [
                    'id' => $item->product->id,
                    'name' => $item->product->name,
                    'code' => $item->product->code,
                    'price' => $item->product->price,
                    'currency' => $item->product->currency,
                    'image_url' => $item->product->image_url,
                ] : null,
            ])->values(),
            'count' => $items->sum('quantity'),
            'subtotal' => $subtotal,
            'currency' => $currency,
        ];
    }
}
