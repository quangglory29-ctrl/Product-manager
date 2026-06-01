<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'quantity' => $this->quantity,
            'line_total' => round(($this->product?->price ?? 0) * $this->quantity, 2),
            'product' => $this->product ? new ProductResource($this->product) : null,
        ];
    }
}
