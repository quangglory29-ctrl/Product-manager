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
            'provider_session_id' => $this->provider_session_id,
            'provider_payment_id' => $this->provider_payment_id,
            'currency' => $this->currency,
            'subtotal' => $this->subtotal,
            'total' => $this->total,
            'email' => $this->email,
            'phone' => $this->phone,
            'shipping_address' => $this->shipping_address,
            'paid_at' => optional($this->paid_at)?->toISOString(),
            'refunded_at' => optional($this->refunded_at)?->toISOString(),
            'created_at' => optional($this->created_at)?->toISOString(),
            'provider_payload' => $this->provider_payload,
            'error_message' => data_get($this->provider_payload, 'capture_error')
                ?? data_get($this->provider_payload, 'webhook.error.message')
                ?? data_get($this->provider_payload, 'webhook.resource.status_details.reason')
                ?? data_get($this->provider_payload, 'webhook.resource.status_details')
                ?? data_get($this->provider_payload, 'error.message'),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
