<?php

declare(strict_types=1);

namespace App\Billing;

use App\Billing\Ports\ExchangeRateProvider;

/**
 * Converts a EUR price into another currency. A domain service that depends on
 * the ExchangeRateProvider *port* — it has no idea which vendor (or fake)
 * sits behind it. That decoupling is what the architecture tests enforce.
 */
final readonly class PriceConverter
{
    public function __construct(private ExchangeRateProvider $rates) {}

    public function convert(Money $eur, string $currencyCode): Money
    {
        return $eur->multiplyBy($this->rates->rateFor($currencyCode));
    }
}
