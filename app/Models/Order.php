<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'order_number',
        'status',
        'payment_provider',
        'provider_session_id',
        'provider_payment_id',
        'currency',
        'subtotal',
        'total',
        'email',
        'phone',
        'shipping_address',
        'paid_at',
        'refunded_at',
        'provider_payload',
        'refund_id',
    ];

    protected $casts = [
        'subtotal' => 'float',
        'total' => 'float',
        'provider_payload' => 'array',
        'paid_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
