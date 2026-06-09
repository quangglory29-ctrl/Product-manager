<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REFUNDED = 'refunded';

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
        'paid_at' => 'datetime',
        'refunded_at' => 'datetime',
        'provider_payload' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $order) {
            if (! $order->order_number) {
                $order->order_number = 'ORD-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(6));
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
    public function stripe()
    {
        return $this->hasOne(OrderStripe::class);
    }

    public function paypal()
    {
        return $this->hasOne(OrderPaypal::class);
    }
}
