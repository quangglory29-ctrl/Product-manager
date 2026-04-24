<?php

namespace App\Models;

use App\Services\ProductImageService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes, HasFactory;

    protected $fillable = [
        'name',
        'code',
        'price',
        'color',
        'image',
        'currency',
        'description',
    ];

    protected $casts = [
        'price' => 'float',
    ];

    public function getImageUrlAttribute(): ?string
    {
        return app(ProductImageService::class)->url($this->image);
    }
}
