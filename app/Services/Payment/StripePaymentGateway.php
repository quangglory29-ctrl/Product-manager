<?php

namespace App\Services\Payment;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class StripePaymentGateway implements PaymentGateway
{
    public function createCheckout(Order $order, string $successUrl, string $cancelUrl): array
    {
        $secret = config('services.stripe.secret');

        if (! $secret) {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        $payload = [
            'mode' => 'payment',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'customer_email' => $order->email,
            'metadata[order_id]' => (string) $order->id,
        ];

        $index = 0;
        foreach ($order->items as $item) {
            $payload["line_items[$index][quantity]"] = $item->quantity;
            $payload["line_items[$index][price_data][currency]"] = strtolower($item->currency ?: $order->currency);
            $payload["line_items[$index][price_data][product_data][name]"] = $item->product_name;
            $payload["line_items[$index][price_data][unit_amount]"] = (int) round($item->unit_price * 100);
            $index++;
        }

        $response = Http::asForm()
            ->withToken($secret)
            ->post('https://api.stripe.com/v1/checkout/sessions', $payload);

        if ($response->failed()) {
            throw new RuntimeException($response->json('error.message') ?: 'Stripe checkout session could not be created.');
        }

        $data = $response->json();

        $order->forceFill([
            'provider_session_id' => $data['id'] ?? null,
            'provider_payment_id' => $data['payment_intent'] ?? null,
            'provider_payload' => $data,
        ])->save();

        return [
            'checkout_url' => $data['url'],
            'provider_session_id' => $data['id'] ?? null,
        ];
    }
    public function fetchCheckoutSession(string $sessionId): array
    {
        $secret = config('services.stripe.secret');

        if (! $secret) {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        $response = Http::withToken($secret)
            ->get("https://api.stripe.com/v1/checkout/sessions/{$sessionId}");

        if ($response->failed()) {
            throw new RuntimeException($response->json('error.message') ?: 'Stripe checkout session could not be fetched.');
        }

        return $response->json();
    }

    public function refund(Order $order): array
    {
        $secret = config('services.stripe.secret');

        if (! $secret) {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        if (! $order->provider_payment_id) {
            throw new RuntimeException('Stripe payment intent is missing.');
        }

        $response = Http::asForm()
            ->withToken($secret)
            ->post('https://api.stripe.com/v1/refunds', [
                'payment_intent' => $order->provider_payment_id,
                'metadata[order_id]' => (string) $order->id,
            ]);

        if ($response->failed()) {
            throw new RuntimeException($response->json('error.message') ?: 'Stripe refund failed.');
        }

        return $response->json();
    }
}


