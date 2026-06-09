<?php

namespace App\Services\Payment;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class StripePaymentGateway implements PaymentGateway
{
    private const STRIPE_BASE_URL = 'https://api.stripe.com';
    private const CHECKOUT_SESSION_ENDPOINT = '/v1/checkout/sessions';
    private const CHECKOUT_SESSION_DETAIL_ENDPOINT = '/v1/checkout/sessions/{session_id}';
    private const REFUND_ENDPOINT = '/v1/refunds';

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
            ->post(self::STRIPE_BASE_URL . self::CHECKOUT_SESSION_ENDPOINT, $payload);

        if ($response->failed()) {
            throw new RuntimeException($response->json('error.message') ?: 'Stripe checkout session could not be created.');
        }

        $data = $response->json();

        return [
            'checkout_url' => $data['url'],
            'provider_session_id' => $data['id'] ?? null,
            'payment_intent_id' => $data['payment_intent'] ?? null,
            'payment_status' => $data['payment_status'] ?? null,
            'raw_payload' => $data,
        ];
    }

    public function fetchCheckoutSession(string $sessionId): array
    {
        $secret = config('services.stripe.secret');

        if (! $secret) {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        $response = Http::withToken($secret)
            ->get(self::STRIPE_BASE_URL . str_replace('{session_id}', $sessionId, self::CHECKOUT_SESSION_DETAIL_ENDPOINT));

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

        $order->loadMissing('stripe');

        $paymentIntentId = $order->stripe?->payment_intent_id;

        if (! $paymentIntentId) {
            throw new RuntimeException('Stripe payment intent is missing.');
        }

        $response = Http::asForm()
            ->withToken($secret)
            ->post(self::STRIPE_BASE_URL . self::REFUND_ENDPOINT, [
                'payment_intent' => $paymentIntentId,
                'metadata[order_id]' => (string) $order->id,
            ]);

        if ($response->failed()) {
            throw new RuntimeException($response->json('error.message') ?: 'Stripe refund failed.');
        }

        return $response->json();
    }
}