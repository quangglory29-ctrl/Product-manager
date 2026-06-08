<?php

namespace App\Http\Resources;

use App\Services\Payment\CurrencyConverter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $currencyConverter = app(CurrencyConverter::class);
        $unitPrice = $this->product ? $currencyConverter->toBase($this->product->price, $this->product->currency) : 0;

        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'quantity' => $this->quantity,
            'line_total' => round($unitPrice * $this->quantity, 2),
            'product' => $this->product ? array_merge((new ProductResource($this->product))->resolve($request), [
                'display_price' => $unitPrice,
                'display_currency' => $currencyConverter->baseCurrency(),
            ]) : null,
        ];
    }
}
