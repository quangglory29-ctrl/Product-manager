<?php

namespace App\Http\Controllers\Api\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Mail\OrderCheckoutMail;
use App\Models\CartItem;
use App\Models\Order;
use App\Services\Cart\CartService;
use App\Services\Payment\CurrencyConverter;
use App\Services\Payment\PaypalPaymentGateway;
use App\Services\Payment\StripePaymentGateway;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Models\OrderPaypal;
use App\Models\OrderStripe;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(
        private CartService $cartService,
        private CurrencyConverter $currencyConverter,
        private StripePaymentGateway $stripePaymentGateway,
        private PaypalPaymentGateway $paypalPaymentGateway,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->with(['items', 'stripe', 'paypal'])
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(10);

        return response()->json([
            'data' => OrderResource::collection($orders->getCollection()),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'from' => $orders->firstItem(),
                'to' => $orders->lastItem(),
            ],
        ]);
    }

    public function show(Request $request, string $locale, Order $order): JsonResponse
    {
        $this->authorizeOwner($request, $order);

        return response()->json([
            'data' => new OrderResource($order->load(['items', 'stripe', 'paypal'])),
        ]);
    }

    public function checkout(CheckoutRequest $request): JsonResponse
    {
        $summary = $this->cartService->summary($request->user());

        if ($summary['items']->isEmpty()) {
            return response()->json([
                'message' => 'Your cart is empty.',
            ], 422);
        }

        $validated = $request->validated();
        $order = DB::transaction(function () use ($request, $summary, $validated) {
            $baseCurrency = $this->currencyConverter->baseCurrency();
            $baseSubtotal = round($summary['items']->sum(function (CartItem $cartItem) {
                $product = $cartItem->product;

                return $product ? $this->currencyConverter->toBase($product->price, $product->currency) * $cartItem->quantity : 0;
            }), 2);

            $order = Order::query()->create([
                'user_id' => $request->user()->id,
                'status' => Order::STATUS_IN_PROGRESS,
                'payment_provider' => $validated['payment_provider'],
                'currency' => $baseCurrency,
                'subtotal' => $baseSubtotal,
                'total' => $baseSubtotal,
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'shipping_address' => $validated['shipping_address'],
            ]);

            $summary['items']->each(function (CartItem $cartItem) use ($order) {
                $product = $cartItem->product;

                if (! $product) {
                    return;
                }

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_code' => $product->code,
                    'currency' => $order->currency,
                    'unit_price' => $this->currencyConverter->toBase($product->price, $product->currency),
                    'quantity' => $cartItem->quantity,
                    'total' => round($this->currencyConverter->toBase($product->price, $product->currency) * $cartItem->quantity, 2),
                ]);
            });

            $this->cartService->empty($request->user());

            return $order->load('items');
        });

        $successUrl = $this->frontendUrl("/{$request->route('locale')}/payment-result?order={$order->id}&session_id={CHECKOUT_SESSION_ID}");
        $cancelUrl = $this->frontendUrl("/{$request->route('locale')}/payment-result?order={$order->id}&status=failed");

        if ($order->payment_provider === 'paypal') {
            $successUrl = $this->backendUrl("/api/{$request->route('locale')}/orders/paypal/return?order={$order->id}");
            $cancelUrl = $this->backendUrl("/api/{$request->route('locale')}/orders/paypal/cancel?order={$order->id}");
        }

        $checkout = $this->gateway($order->payment_provider)->createCheckout($order, $successUrl, $cancelUrl);

        if ($order->payment_provider === 'stripe') {
            $order->stripe()->create([
                'checkout_session_id' => $checkout['provider_session_id'] ?? null,
                'payment_intent_id' => $checkout['payment_intent_id'] ?? null,
                'checkout_url' => $checkout['checkout_url'] ?? null,
                'payment_status' => $checkout['payment_status'] ?? null,
                'raw_payload' => $checkout['raw_payload'] ?? $checkout,
            ]);
        }

        if ($order->payment_provider === 'paypal') {
            $order->paypal()->create([
                'paypal_order_id' => $checkout['provider_session_id'] ?? null,
                'approve_url' => $checkout['checkout_url'] ?? null,
                'payment_status' => $checkout['payment_status'] ?? null,
                'raw_payload' => $checkout['raw_payload'] ?? $checkout,
            ]);
        }

        Mail::to($order->email)->send(new OrderCheckoutMail($order->fresh('items')));

        return response()->json([
            'message' => 'Order created. Redirect to payment provider.',
            'data' => new OrderResource($order->fresh(['items', 'stripe', 'paypal'])),
            'checkout_url' => $checkout['checkout_url'],
        ], 201);
    }

    public function refund(Request $request, string $locale, Order $order): JsonResponse
    {
        $this->authorizeOwner($request, $order);

        if ($order->status !== Order::STATUS_SUCCESS) {
            return response()->json([
                'message' => 'Only successful orders can be refunded.',
            ], 422);
        }

        $order->loadMissing(['stripe', 'paypal']);

        $payload = $this->gateway($order->payment_provider)->refund($order);

        $refundId = data_get($payload, 'id');

        $order->forceFill([
            'status' => Order::STATUS_REFUNDED,
            'refunded_at' => now(),
            'refund_id' => $refundId,
        ])->save();

        if ($order->payment_provider === 'stripe') {
            $order->stripe()->update([
                'refund_id' => data_get($payload, 'id'),
                'raw_payload' => array_merge($order->stripe?->raw_payload ?? [], ['refund' => $payload]),
            ]);
        }

        if ($order->payment_provider === 'paypal') {
            $order->paypal()->update([
                'refund_id' => data_get($payload, 'id'),
                'raw_payload' => array_merge($order->paypal?->raw_payload ?? [], ['refund' => $payload]),
            ]);
        }

        return response()->json([
            'message' => 'Refund requested successfully.',
            'data' => new OrderResource($order->fresh(['items', 'stripe', 'paypal'])),
        ]);
    }

    public function receipt(Request $request, string $locale, string $orderNumber): JsonResponse
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        $this->authorizeOwner($request, $order);

        return response()->json([
            'data' => new OrderResource($order->load(['items', 'stripe', 'paypal'])),
        ]);
    }

    public function invoice(Request $request, string $locale, Order $order)
    {
        $this->authorizeOwner($request, $order);

        $pdf = Pdf::loadView('pdf.invoice', [
            'order' => $order->load('items'),
        ]);

        return $pdf->download("invoice-{$order->order_number}.pdf");
    }
    public function syncStatus(Request $request, string $locale, Order $order): JsonResponse
    {
        $this->authorizeOwner($request, $order);

        if ($order->payment_provider !== 'stripe') {
            return response()->json([
                'message' => 'Sync is only supported for Stripe orders.',
                'data' => new OrderResource($order->load('items')),
            ]);
        }

        $order->loadMissing('stripe');

        $sessionId = $request->query('session_id') ?: $order->stripe?->checkout_session_id;

        if (! $sessionId) {
            return response()->json([
                'message' => 'Stripe session id is missing.',
                'data' => new OrderResource($order->load('items')),
            ], 422);
        }

        try {
            $session = $this->stripePaymentGateway->fetchCheckoutSession($sessionId);

            $paymentStatus = data_get($session, 'payment_status');
            $sessionStatus = data_get($session, 'status');
            $payload = array_merge($order->stripe?->raw_payload ?? [], ['session_sync' => $session]);
            if ($paymentStatus === 'paid') {
                $order->forceFill([
                    'status' => Order::STATUS_SUCCESS,
                    'paid_at' => $order->paid_at ?: now(),
                ])->save();
                $order->stripe()->updateOrCreate(
                    ['order_id' => $order->id],
                    [
                        'checkout_session_id' => $session['id'] ?? $order->stripe?->checkout_session_id,
                        'payment_intent_id' => data_get($session, 'payment_intent') ?: $order->stripe?->payment_intent_id,
                        'payment_status' => $paymentStatus,
                        'raw_payload' => $payload,
                    ]
                );
            } elseif (in_array($sessionStatus, ['expired', 'canceled'], true) || $paymentStatus === 'unpaid') {
                if (! in_array($order->status, [Order::STATUS_SUCCESS, Order::STATUS_REFUNDED], true)) {
                    $order->forceFill([
                        'status' => Order::STATUS_FAILED,
                    ])->save();

                    $order->stripe()->updateOrCreate(
                        ['order_id' => $order->id],
                        [
                            'checkout_session_id' => $session['id'] ?? $order->stripe?->checkout_session_id,
                            'payment_status' => $paymentStatus,
                            'raw_payload' => $payload,
                        ]
                    );
                }
            } else {
                $order->stripe()->updateOrCreate(
                    ['order_id' => $order->id],
                    [
                        'checkout_session_id' => $session['id'] ?? $order->stripe?->checkout_session_id,
                        'payment_status' => $paymentStatus,
                        'raw_payload' => $payload,
                    ]
                );
            }
        } catch (RuntimeException $exception) {
            Log::warning('Stripe order sync failed', [
                'order_id' => $order->id,
                'session_id' => $sessionId,
                'message' => $exception->getMessage(),
            ]);

            $order->stripe()->updateOrCreate(
                ['order_id' => $order->id],
                [
                    'raw_payload' => array_merge($order->stripe?->raw_payload ?? [], [
                        'sync_error' => $exception->getMessage(),
                    ]),
                ]
            );
        }

        return response()->json([
            'message' => 'Order status synced.',
            'data' => new OrderResource($order->fresh(['items', 'stripe', 'paypal'])),
        ]);
    }

    public function paypalReturn(Request $request)
    {
        $order = Order::query()->findOrFail($request->query('order'));
        $order->loadMissing('paypal');

        try {
            $payload = $this->paypalPaymentGateway->capture($order, $request->query('token'));
            $captureId = data_get($payload, 'purchase_units.0.payments.captures.0.id');

            $order->forceFill([
                'status' => Order::STATUS_SUCCESS,
                'paid_at' => now(),
            ])->save();

            $order->paypal()->updateOrCreate(
                ['order_id' => $order->id],
                [
                    'paypal_order_id' => $request->query('token') ?: $order->paypal?->paypal_order_id,
                    'capture_id' => $captureId,
                    'payer_id' => data_get($payload, 'payer.payer_id'),
                    'payment_status' => data_get($payload, 'status'),
                    'raw_payload' => array_merge($order->paypal?->raw_payload ?? [], ['capture' => $payload]),
                ]
            );
        } catch (RuntimeException $exception) {
            $order->forceFill([
                'status' => Order::STATUS_FAILED,
            ])->save();

            $order->paypal()->updateOrCreate(
                ['order_id' => $order->id],
                [
                    'paypal_order_id' => $request->query('token') ?: $order->paypal?->paypal_order_id,
                    'raw_payload' => array_merge($order->paypal?->raw_payload ?? [], [
                        'capture_error' => $exception->getMessage(),
                    ]),
                ]
            );
        }
        return redirect($this->frontendUrl("/{$request->route('locale')}/payment-result?order={$order->id}&status={$order->status}"));
    }

    public function paypalCancel(Request $request)
    {
        $order = Order::query()->findOrFail($request->query('order'));

        $order->forceFill(['status' => Order::STATUS_FAILED])->save();

        return redirect($this->frontendUrl("/{$request->route('locale')}/payment-result?order={$order->id}&status=failed"));
    }


    private function frontendUrl(string $path): string
    {
        return rtrim((string) config('app.frontend_url', config('app.url')), '/') . '/' . ltrim($path, '/');
    }


    private function backendUrl(string $path): string
    {
        return rtrim((string) config('app.url'), '/') . '/' . ltrim($path, '/');
    }

    private function gateway(string $provider)
    {
        return match ($provider) {
            'stripe' => $this->stripePaymentGateway,
            'paypal' => $this->paypalPaymentGateway,
            default => throw new RuntimeException('Unsupported payment provider.'),
        };
    }

    private function authorizeOwner(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 403);
    }
}

