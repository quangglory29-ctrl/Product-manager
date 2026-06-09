<?php

namespace App\Http\Controllers\Api\Payment;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class PaymentWebhookController extends Controller
{
    private const PAYPAL_ACCESS_TOKEN_ENDPOINT = '/v1/oauth2/token';
    private const PAYPAL_VERIFY_WEBHOOK_SIGNATURE_ENDPOINT = '/v1/notifications/verify-webhook-signature';

    public function stripe(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');
        $secret = config('services.stripe.webhook_secret');

        if ($secret && ! $this->validStripeSignature($payload, $signature, $secret)) {
            Log::warning('Stripe webhook signature invalid', [
                'has_signature' => (bool) $signature,
                'event_preview' => substr($payload, 0, 500),
            ]);

            return response()->json(['message' => 'Invalid Stripe signature.'], Response::HTTP_BAD_REQUEST);
        }

        $event = $request->json()->all();
        $type = $event['type'] ?? null;
        $object = $event['data']['object'] ?? [];
        $orderId = data_get($object, 'metadata.order_id');

        if (! $orderId && ($object['id'] ?? null)) {
            $orderId = Order::query()->where('provider_session_id', $object['id'])->value('id');
        }

        Log::info('Stripe webhook received', [
            'type' => $type,
            'order_id' => $orderId,
            'object_id' => $object['id'] ?? null,
            'payment_intent' => $object['payment_intent'] ?? null,
        ]);

        if ($orderId && $order = Order::query()->find($orderId)) {
            match ($type) {
                'checkout.session.completed' => $this->markSuccess($order, $object['payment_intent'] ?? null, $event),
                'payment_intent.payment_failed', 'checkout.session.expired' => $this->markFailed($order, $event),
                'charge.refunded', 'refund.updated' => $this->markRefunded($order, $event),
                default => null,
            };
        }

        return response()->json(['received' => true]);
    }

    public function paypal(Request $request): JsonResponse
    {
        if (! $this->validPaypalWebhook($request)) {
            return response()->json(['message' => 'Invalid PayPal signature.'], Response::HTTP_BAD_REQUEST);
        }

        $event = $request->json()->all();
        $type = $event['event_type'] ?? null;
        $resource = $event['resource'] ?? [];
        $invoiceId = data_get($resource, 'invoice_id') ?: data_get($resource, 'supplementary_data.related_ids.order_id');
        $order = null;

        if ($invoiceId) {
            $order = Order::query()
                ->where('order_number', $invoiceId)
                ->orWhere('provider_session_id', $invoiceId)
                ->first();
        }

        if (! $order && $captureId = ($resource['id'] ?? null)) {
            $order = Order::query()->where('provider_payment_id', $captureId)->first();
        }

        if ($order) {
            match ($type) {
                'PAYMENT.CAPTURE.COMPLETED' => $this->markSuccess($order, $resource['id'] ?? null, $event),
                'PAYMENT.CAPTURE.DENIED', 'CHECKOUT.ORDER.VOIDED' => $this->markFailed($order, $event),
                'PAYMENT.CAPTURE.REFUNDED' => $this->markRefunded($order, $event),
                default => null,
            };
        }

        return response()->json(['received' => true]);
    }

    private function markSuccess(Order $order, ?string $providerPaymentId, array $payload): void
    {
        if ($order->status === Order::STATUS_REFUNDED) {
            return;
        }

        $order->forceFill([
            'status' => Order::STATUS_SUCCESS,
            'provider_payment_id' => $providerPaymentId ?: $order->provider_payment_id,
            'paid_at' => $order->paid_at ?: now(),
            'provider_payload' => array_merge($order->provider_payload ?? [], ['webhook' => $payload]),
        ])->save();
    }

    private function markFailed(Order $order, array $payload): void
    {
        if ($order->status === Order::STATUS_SUCCESS || $order->status === Order::STATUS_REFUNDED) {
            return;
        }

        $order->forceFill([
            'status' => Order::STATUS_FAILED,
            'provider_payload' => array_merge($order->provider_payload ?? [], ['webhook' => $payload]),
        ])->save();
    }

    private function markRefunded(Order $order, array $payload): void
    {
        $order->forceFill([
            'status' => Order::STATUS_REFUNDED,
            'refunded_at' => $order->refunded_at ?: now(),
            'provider_payload' => array_merge($order->provider_payload ?? [], ['webhook' => $payload]),
        ])->save();
    }

    private function validStripeSignature(string $payload, ?string $signatureHeader, string $secret): bool
    {
        if (! $signatureHeader) {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, null);

            if ($key === 't') {
                $timestamp = $value;
            }

            if ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if (! $timestamp || empty($signatures)) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    private function validPaypalWebhook(Request $request): bool
    {
        $webhookId = config('services.paypal.webhook_id');

        if (! $webhookId) {
            return true;
        }

        $clientId = config('services.paypal.client_id');
        $secret = config('services.paypal.secret');
        $baseUrl = rtrim((string) config('services.paypal.base_url'), '/');

        $tokenResponse = Http::asForm()
            ->withBasicAuth($clientId, $secret)
            ->post($baseUrl . self::PAYPAL_ACCESS_TOKEN_ENDPOINT, ['grant_type' => 'client_credentials']);

        if ($tokenResponse->failed()) {
            return false;
        }

        $verifyResponse = Http::withToken($tokenResponse->json('access_token'))
            ->post($baseUrl . self::PAYPAL_VERIFY_WEBHOOK_SIGNATURE_ENDPOINT, [
                'auth_algo' => $request->header('PAYPAL-AUTH-ALGO'),
                'cert_url' => $request->header('PAYPAL-CERT-URL'),
                'transmission_id' => $request->header('PAYPAL-TRANSMISSION-ID'),
                'transmission_sig' => $request->header('PAYPAL-TRANSMISSION-SIG'),
                'transmission_time' => $request->header('PAYPAL-TRANSMISSION-TIME'),
                'webhook_id' => $webhookId,
                'webhook_event' => $request->json()->all(),
            ]);

        return $verifyResponse->ok() && $verifyResponse->json('verification_status') === 'SUCCESS';
    }
}