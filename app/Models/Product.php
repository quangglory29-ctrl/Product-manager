<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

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
}
