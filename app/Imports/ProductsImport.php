<?php

namespace App\Imports;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ProductsImport implements ToCollection, WithHeadingRow
{
    /**
     * @param Collection $rows
     */
    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $data = [
                'name' => $row['name'] ?? null,
                'code' => $row['code'] ?? null,
                'price' => $row['price'] ?? null,
                'color' => $row['color'] ?? null,
                'currency' => $row['currency'] ?? null,
                'description' => $row['description'] ?? null,
                'image' => $row['image'] ?? null,
            ];

            Validator::make($data, [
                'name' => ['required', 'string', 'max:255'],
                'code' => ['required', 'string', 'max:255'],
                'price' => ['required', 'numeric', 'min:0'],
                'color' => ['required', 'string', 'max:255'],
                'currency' => ['required', 'string', 'max:20'],
                'description' => ['nullable', 'string'],
                'image' => ['nullable', 'string'],
            ])->validate();

            Product::updateOrCreate(
                ['code' => $data['code']],
                $data
            );
        }
    }
}