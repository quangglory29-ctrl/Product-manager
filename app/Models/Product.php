<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use softDeletes;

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
        if (! is_string($this->image) || $this->image === '') {
            return null;
        }

        $baseUrl = app()->bound('request')
            ? request()->getSchemeAndHttpHost()
            : rtrim((string) config('app.url'), '/');

        return rtrim($baseUrl, '/').'/'.ltrim($this->image, '/');
    }
}
