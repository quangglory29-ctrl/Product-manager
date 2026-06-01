<?php

namespace App\Services\Payment;

class CurrencyConverter
{
    private const BASE_CURRENCY = 'USD';

    private const RATES_TO_USD = [
        'USD' => 1,
        'EUR' => 1.08,
        'VND' => 0.000039,
    ];

    public function baseCurrency(): string
    {
        return self::BASE_CURRENCY;
    }

    public function toBase(float $amount, ?string $currency): float
    {
        $currency = strtoupper($currency ?: self::BASE_CURRENCY);
        $rate = self::RATES_TO_USD[$currency] ?? 1;

        return round($amount * $rate, 2);
    }
}
