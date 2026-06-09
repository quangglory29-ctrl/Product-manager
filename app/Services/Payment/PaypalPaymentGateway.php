<?php

namespace App\Services\Payment;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaypalPaymentGateway implements PaymentGateway
{
    private const ACCESS_TOKEN_ENDPOINT = '/v1/oauth2/token';
    private const CHECKOUT_ORDER_ENDPOINT = '/v2/checkout/orders';
    private const CAPTURE_ORDER_ENDPOINT = '/v2/checkout/orders/{paypal_order_id}/capture';
    private const REFUND_CAPTURE_ENDPOINT = '/v2/payments/captures/{capture_id}/refund';

    private function baseUrl(): string
    {
        return rtrim((string) config('services.paypal.base_url'), '/');
    }

    private function accessToken(): string
    {
        $clientId = config('services.paypal.client_id');
        $secret = config('services.paypal.secret');

        if (! $clientId || ! $secret) {
            throw new RuntimeException('PayPal client id/secret is not configured.');
        }

        $response = Http::asForm()
            ->withBasicAuth($clientId, $secret)
            ->post($this->baseUrl() . self::ACCESS_TOKEN_ENDPOINT, [
                'grant_type' => 'client_credentials',
            ]);

        if ($response->failed()) {
            throw new RuntimeException('PayPal access token could not be created.');
        }

        return $response->json('access_token');
    }

    public function createCheckout(Order $order, string $successUrl, string $cancelUrl): array
    {
        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => (string) $order->id,
                'invoice_id' => $order->order_number,
                'amount' => [
                    'currency_code' => strtoupper($order->currency),
                    'value' => number_format($order->total, 2, '.', ''),
                    'breakdown' => [
                        'item_total' => [
                            'currency_code' => strtoupper($order->currency),
                            'value' => number_format($order->subtotal, 2, '.', ''),
                        ],
                    ],
                ],
                'items' => $order->items->map(fn ($item) => [
                    'name' => $item->product_name,
                    'sku' => $item->product_code ?: (string) $item->product_id,
                    'quantity' => (string) $item->quantity,
                    'unit_amount' => [
                        'currency_code' => strtoupper($item->currency ?: $order->currency),
                        'value' => number_format($item->unit_price, 2, '.', ''),
                    ],
                ])->values()->all(),
            ]],
            'application_context' => [
                'brand_name' => config('app.name'),
                'user_action' => 'PAY_NOW',
                'return_url' => $successUrl,
                'cancel_url' => $cancelUrl,
            ],
        ];

        $response = Http::withToken($this->accessToken())
            ->withHeaders(['Prefer' => 'return=representation'])
            ->post($this->baseUrl() . self::CHECKOUT_ORDER_ENDPOINT, $payload);

        if ($response->failed()) {
            throw new RuntimeException($response->json('message') ?: 'PayPal order could not be created.');
        }

        $data = $response->json();
        $approveUrl = collect($data['links'] ?? [])->firstWhere('rel', 'approve')['href'] ?? null;

        $order->forceFill([
            'provider_session_id' => $data['id'] ?? null,
            'provider_payload' => $data,
        ])->save();

        return [
            'checkout_url' => $approveUrl,
            'provider_session_id' => $data['id'] ?? null,
        ];
    }

    public function capture(Order $order, ?string $providerOrderId = null): array
    {
        $order->loadMissing('paypal');

        $paypalOrderId = $providerOrderId ?: $order->paypal?->paypal_order_id;

        if (! $paypalOrderId) {
            throw new RuntimeException('PayPal order id is missing.');
        }

        $response = Http::withToken($this->accessToken())
            ->withHeaders(['Prefer' => 'return=representation'])
            ->post(
                $this->baseUrl() . str_replace('{paypal_order_id}', $paypalOrderId, self::CAPTURE_ORDER_ENDPOINT),
                (object) []
            );

        if ($response->failed()) {
            throw new RuntimeException($response->json('message') ?: 'PayPal capture failed.');
        }

        return $response->json();
    }

    public function refund(Order $order): array
    {
        $order->loadMissing('paypal');

        $captureId = $order->paypal?->capture_id;

        if (! $captureId) {
            throw new RuntimeException('PayPal capture id is missing.');
        }

        $response = Http::withToken($this->accessToken())
            ->post(
                $this->baseUrl() . str_replace('{capture_id}', $captureId, self::REFUND_CAPTURE_ENDPOINT),
                [
                    'amount' => [
                        'currency_code' => strtoupper($order->currency),
                        'value' => number_format($order->total, 2, '.', ''),
                    ],
                    'invoice_id' => 'RF-' . $order->order_number,
                    'note_to_payer' => 'Refund for ' . $order->order_number,
                ]
            );

        if ($response->failed()) {
            throw new RuntimeException($response->json('message') ?: 'PayPal refund failed.');
        }

        return $response->json();
    }
}