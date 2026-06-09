<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderPaypal extends Model
{
    protected $fillable = [
        'order_id',
        'paypal_order_id',
        'capture_id',
        'payer_id',
        'payment_status',
        'refund_id',
        'approve_url',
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