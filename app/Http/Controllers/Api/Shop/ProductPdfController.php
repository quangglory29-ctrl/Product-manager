<?php

namespace App\Http\Controllers\Api\Shop;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use Barryvdh\DomPDF\Facade\Pdf;

class ProductPdfController extends Controller
{
    public function show(string $locale, Product $product)
    {
        $pdf = Pdf::loadView('pdf.product-detail', [
            'product' => $product,
        ]);

        return $pdf->download("product-{$product->code}.pdf");
    }
}
