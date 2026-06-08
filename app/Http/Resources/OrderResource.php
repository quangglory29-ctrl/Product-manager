<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'status' => $this->status,
            'payment_provider' => $this->payment_provider,
            'currency' => $this->currency,
            'subtotal' => $this->subtotal,
            'total' => $this->total,
            'email' => $this->email,
            'phone' => $this->phone,
            'shipping_address' => $this->shipping_address,
            'paid_at' => optional($this->paid_at)?->toISOString(),
            'refunded_at' => optional($this->refunded_at)?->toISOString(),
            'created_at' => optional($this->created_at)?->toISOString(),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'refund_id' => $this->refund_id,
            'provider_details' => $this->payment_provider === 'stripe'
                ? [
                    'checkout_session_id' => $this->stripe?->checkout_session_id,
                    'payment_intent_id' => $this->stripe?->payment_intent_id,
                    'payment_status' => $this->stripe?->payment_status,
                    'refund_id' => $this->stripe?->refund_id,
                ]
                : [
                    'paypal_order_id' => $this->paypal?->paypal_order_id,
                    'capture_id' => $this->paypal?->capture_id,
                    'payment_status' => $this->paypal?->payment_status,
                    'refund_id' => $this->paypal?->refund_id,
                ],
            'error_message' => $this->payment_provider === 'stripe'
                ? data_get($this->stripe?->raw_payload, 'sync_error')
                    ?? data_get($this->stripe?->raw_payload, 'webhook.error.message')
                    ?? data_get($this->stripe?->raw_payload, 'error.message')
                : data_get($this->paypal?->raw_payload, 'capture_error')
                    ?? data_get($this->paypal?->raw_payload, 'webhook.resource.status_details.reason')
                    ?? data_get($this->paypal?->raw_payload, 'webhook.resource.status_details')
                    ?? data_get($this->paypal?->raw_payload, 'error.message'),
        ];
    }
}
