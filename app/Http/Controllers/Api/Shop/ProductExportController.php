<?php

namespace App\Http\Controllers\Api\Shop;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ProductsExport;

class ProductExportController extends Controller
{
    public function excel()
    {
        return Excel::download(new ProductsExport(), 'products.xlsx');
    }

    public function csv()
    {
        return Excel::download(
            new ProductsExport(),
            'products.csv',
            \Maatwebsite\Excel\Excel::CSV,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]
        );
    }
}
