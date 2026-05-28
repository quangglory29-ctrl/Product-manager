<?php

namespace App\Exports;

use App\Models\Product;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ProductsExport implements FromCollection, WithHeadings, WithCustomCsvSettings
{
    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return Product::query()
            ->select([
                'name',
                'code',
                'price',
                'color',
                'currency',
                'description',
                'image',
            ])
            ->orderBy('id')
            ->get()
            ->map(function (Product $product) {
                return [
                    'name' => $product->name,
                    'code' => $product->code,
                    'price' => $product->price,
                    'color' => $product->color,
                    'currency' => $product->currency,
                    'description' => $this->toPlainText($product->description),
                    'image' => $product->image,
                ];
            });
    }

    public function headings(): array
    {
        return [
            'name',
            'code',
            'price',
            'color',
            'currency',
            'description',
            'image',
        ];
    }

    public function getCsvSettings(): array
    {
        return [
            'use_bom' => true,
            'delimiter' => ',',
            'enclosure' => '"',
            'line_ending' => PHP_EOL,
        ];
    }

    private function toPlainText(?string $value): string
    {
        if (! is_string($value) || $value === '') {
            return '';
        }

        $normalized = preg_replace('/<br\s*\/?\s*>/i', "\n", $value);
        $normalized = preg_replace('/<\/p>/i', "\n", (string) $normalized);
        $normalized = strip_tags((string) $normalized);
        $normalized = html_entity_decode($normalized, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/[ \t\x0B\f\r]+/u', ' ', $normalized));
    }
}