<?php

declare(strict_types=1);

namespace App\Billing\Ports;

/**
 * A PORT (hexagonal architecture): the domain's outward-facing contract for
 * fetching exchange rates. The domain depends on this interface, never on the
 * concrete vendor adapter — so the vendor is a detail we can swap or fake.
 */
interface ExchangeRateProvider
{
    /**
     * Rate to multiply a EUR amount by to get $currencyCode (e.g. 1.08 for USD).
     */
    public function rateFor(string $currencyCode): float;
}
