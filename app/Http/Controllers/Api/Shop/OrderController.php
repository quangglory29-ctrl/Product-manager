<?php

namespace App\Http\Controllers\Api\Shop;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function checkout(Request $request, string $locale): JsonResponse
    {
        $data = $request->validate([
            'shipping_address' => ['required', 'string'],
            'payment_method' => ['required', 'string'],
        ]);

        $user = $request->user();
        $cartItems = CartItem::query()->with('product')->where('user_id', $user->id)->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Cart is empty.'], 422);
        }

        $subtotal = $cartItems->sum(fn ($item) => (float) ($item->product?->price ?? 0) * (int) $item->quantity);
        $currency = $cartItems->first()?->product?->currency ?? 'USD';

        $order = DB::transaction(function () use ($user, $cartItems, $data, $subtotal, $currency) {
            $order = Order::query()->create([
                'user_id' => $user->id,
                'order_number' => 'ORD-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4)),
                'status' => 'success',
                'payment_provider' => $data['payment_method'],
                'currency' => $currency,
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'email' => $user->email ?? 'no-email@example.com',
                'phone' => $user->phone ?? 'N/A',
                'shipping_address' => $data['shipping_address'],
                'paid_at' => now(),
            ]);

            foreach ($cartItems as $item) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product?->name ?? 'Unknown product',
                    'product_code' => $item->product?->code,
                    'currency' => $item->product?->currency ?? 'USD',
                    'unit_price' => $item->product?->price ?? 0,
                    'quantity' => $item->quantity,
                    'total' => (float) ($item->product?->price ?? 0) * (int) $item->quantity,
                ]);
            }

            CartItem::query()->where('user_id', $user->id)->delete();

            return $order->load('items');
        });

        return response()->json([
            'message' => 'Order created successfully.',
            'data' => $order,
        ], 201);
    }

    public function index(Request $request, string $locale): JsonResponse
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get();

        return response()->json(['data' => $orders]);
    }

    public function show(Request $request, string $locale, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        return response()->json(['data' => $order->load('items')]);
    }

    public function syncStatus(Request $request, string $locale, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        return response()->json(['data' => $order->load('items')]);
    }

    public function refund(Request $request, string $locale, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        $order->update(['status' => 'refunded', 'refunded_at' => now()]);
        return response()->json(['message' => 'Order refunded.', 'data' => $order]);
    }

    public function receipt(Request $request, string $locale, string $orderNumber): JsonResponse
    {
        $order = Order::query()
            ->with('items')
            ->where('user_id', $request->user()->id)
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        return response()->json(['data' => $order]);
    }

    public function invoice(Request $request, string $locale, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        return response()->json(['data' => $order->load('items')]);
    }
}
