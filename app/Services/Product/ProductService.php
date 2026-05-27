<?php

namespace App\Services\Product;

use App\Models\Product;

class ProductService
{
    public function generateUniqueProductCode(): string
    {
        do {
            $code = 'PRD-' . strtoupper(bin2hex(random_bytes(4)));
        } while (Product::where('code', $code)->exists());

        return $code;
    }
}
