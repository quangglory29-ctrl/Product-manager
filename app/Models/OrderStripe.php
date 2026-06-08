<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStripe extends Model
{
    protected $fillable = [
        'order_id',
        'checkout_session_id',
        'payment_intent_id',
        'charge_id',
        'customer_id',
        'payment_status',
        'refund_id',
        'checkout_url',
        'raw_payload',
    ];

    protected $casts = [
        'raw_payload' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}