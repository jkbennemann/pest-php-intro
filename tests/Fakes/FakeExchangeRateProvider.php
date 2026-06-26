<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Billing\Ports\ExchangeRateProvider;
use InvalidArgumentException;

/**
 * An in-memory adapter for the ExchangeRateProvider port. Because the domain
 * depends on the port (not the vendor), tests swap the real HTTP adapter for
 * this — fast, deterministic, offline.
 */
final readonly class FakeExchangeRateProvider implements ExchangeRateProvider
{
    /** @param array<string, float> $rates */
    public function __construct(private array $rates = ['USD' => 1.10]) {}

    public function rateFor(string $currencyCode): float
    {
        return $this->rates[$currencyCode]
            ?? throw new InvalidArgumentException("No fake rate configured for {$currencyCode}.");
    }
}
