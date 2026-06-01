<?php

namespace App\Services\Payment;

use App\Models\Order;

interface PaymentGateway
{
    public function createCheckout(Order $order, string $successUrl, string $cancelUrl): array;

    public function refund(Order $order): array;
}

