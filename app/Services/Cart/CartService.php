<?php

namespace App\Services\Cart;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Payment\CurrencyConverter;
use Illuminate\Database\Eloquent\Collection;

class CartService
{
    public function __construct(private CurrencyConverter $currencyConverter)
    {
    }

    public function items(User $user): Collection
    {
        return CartItem::query()
            ->with('product')
            ->where('user_id', $user->id)
            ->latest('id')
            ->get();
    }

    public function summary(User $user): array
    {
        $items = $this->items($user);
        $count = (int) $items->sum('quantity');
        $subtotal = round((float) $items->sum(function (CartItem $item) {
            $product = $item->product;

            return $product ? $this->currencyConverter->toBase($product->price, $product->currency) * $item->quantity : 0;
        }), 2);
        $currency = $this->currencyConverter->baseCurrency();

        return compact('items', 'count', 'subtotal', 'currency');
    }

    public function add(User $user, Product $product): CartItem
    {
        $item = CartItem::query()->firstOrNew([
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        $item->quantity = $item->exists ? ((int) $item->quantity + 1) : 1;
        $item->save();

        return $item->load('product');
    }

    public function remove(User $user, Product $product): void
    {
        CartItem::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->delete();
    }

    public function updateQuantity(User $user, Product $product, int $quantity): ?CartItem
    {
        if ($quantity <= 0) {
            $this->remove($user, $product);

            return null;
        }

        $item = CartItem::query()->updateOrCreate([
            'user_id' => $user->id,
            'product_id' => $product->id,
        ], [
            'quantity' => $quantity,
        ]);

        return $item->load('product');
    }

    public function empty(User $user): void
    {
        CartItem::query()->where('user_id', $user->id)->delete();
    }
}
