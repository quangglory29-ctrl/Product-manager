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
            ->with('items')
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
            'data' => new OrderResource($order->load('items')),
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

        Mail::to($order->email)->send(new OrderCheckoutMail($order->fresh('items')));

        return response()->json([
            'message' => 'Order created. Redirect to payment provider.',
            'data' => new OrderResource($order->fresh('items')),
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

        $payload = $this->gateway($order->payment_provider)->refund($order);

        $order->forceFill([
            'status' => Order::STATUS_REFUNDED,
            'refunded_at' => now(),
            'provider_payload' => array_merge($order->provider_payload ?? [], ['refund' => $payload]),
        ])->save();

        return response()->json([
            'message' => 'Refund requested successfully.',
            'data' => new OrderResource($order->fresh('items')),
        ]);
    }

    public function receipt(Request $request, string $locale, Order $order)
    {
        $this->authorizeOwner($request, $order);

        return view('pdf.receipt', [
            'order' => $order->load('items'),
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

        $sessionId = $request->query('session_id') ?: $order->provider_session_id;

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
            $payload = array_merge($order->provider_payload ?? [], ['session_sync' => $session]);

            if ($paymentStatus === 'paid') {
                $order->forceFill([
                    'status' => Order::STATUS_SUCCESS,
                    'provider_session_id' => $session['id'] ?? $order->provider_session_id,
                    'provider_payment_id' => data_get($session, 'payment_intent') ?: $order->provider_payment_id,
                    'paid_at' => $order->paid_at ?: now(),
                    'provider_payload' => $payload,
                ])->save();
            } elseif (in_array($sessionStatus, ['expired', 'canceled'], true) || $paymentStatus === 'unpaid') {
                if (! in_array($order->status, [Order::STATUS_SUCCESS, Order::STATUS_REFUNDED], true)) {
                    $order->forceFill([
                        'status' => Order::STATUS_FAILED,
                        'provider_payload' => $payload,
                    ])->save();
                }
            } else {
                $order->forceFill([
                    'provider_session_id' => $session['id'] ?? $order->provider_session_id,
                    'provider_payload' => $payload,
                ])->save();
            }
        } catch (RuntimeException $exception) {
            Log::warning('Stripe order sync failed', [
                'order_id' => $order->id,
                'session_id' => $sessionId,
                'message' => $exception->getMessage(),
            ]);

            $order->forceFill([
                'provider_payload' => array_merge($order->provider_payload ?? [], [
                    'sync_error' => $exception->getMessage(),
                ]),
            ])->save();
        }

        return response()->json([
            'message' => 'Order status synced.',
            'data' => new OrderResource($order->fresh('items')),
        ]);
    }

    public function paypalReturn(Request $request)
    {
        $order = Order::query()->findOrFail($request->query('order'));

        try {
            $payload = $this->paypalPaymentGateway->capture($order, $request->query('token'));
            $captureId = data_get($payload, 'purchase_units.0.payments.captures.0.id');

            $order->forceFill([
                'status' => Order::STATUS_SUCCESS,
                'provider_payment_id' => $captureId,
                'paid_at' => now(),
                'provider_payload' => array_merge($order->provider_payload ?? [], ['capture' => $payload]),
            ])->save();
        } catch (RuntimeException $exception) {
            $order->forceFill([
                'status' => Order::STATUS_FAILED,
                'provider_payload' => array_merge($order->provider_payload ?? [], ['capture_error' => $exception->getMessage()]),
            ])->save();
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

