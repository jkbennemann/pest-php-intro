<?php

declare(strict_types=1);

namespace App\Infrastructure\Billing;

use App\Billing\Ports\ExchangeRateProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * An ADAPTER: the concrete implementation of the ExchangeRateProvider port,
 * talking to the Frankfurter FX API (https://frankfurter.dev — free, no key).
 *
 * This is the ONLY class that knows the vendor's URL and response shape. If the
 * vendor renames `rates` tomorrow, exactly one class breaks — and one contract
 * test (tests/Contract) catches it. The rest of the app, talking to the port,
 * is insulated.
 */
final readonly class FrankfurterExchangeRateProvider implements ExchangeRateProvider
{
    public function __construct(private string $baseUrl = 'https://api.frankfurter.app') {}

    public function rateFor(string $currencyCode): float
    {
        $response = Http::baseUrl($this->baseUrl)
            ->get('/latest', ['base' => 'EUR', 'symbols' => $currencyCode])
            ->throw();

        $rate = $response->json("rates.{$currencyCode}");

        if (! is_numeric($rate)) {
            throw new RuntimeException("Frankfurter response is missing rates.{$currencyCode} — the vendor contract may have changed.");
        }

        return (float) $rate;
    }
}
