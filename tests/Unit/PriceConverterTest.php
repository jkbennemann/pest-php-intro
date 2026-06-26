<?php

declare(strict_types=1);

use App\Billing\Money;
use App\Billing\PriceConverter;
use Tests\Fakes\FakeExchangeRateProvider;

/*
 | The hexagonal payoff: PriceConverter is domain logic that talks to a vendor
 | through a port. Here we drive it with an in-memory fake — no HTTP, no network,
 | fully deterministic. The vendor adapter is tested separately (Feature/Contract).
 */

it('converts a EUR price using the injected exchange rate', function () {
    $converter = new PriceConverter(new FakeExchangeRateProvider(['USD' => 1.10]));

    // €12.99 * 1.10 = 1428.9 -> 1429 cents
    expect($converter->convert(new Money(1299), 'USD'))->toBeMoney(1429);
});

it('supports any currency the provider knows', function (string $currency, float $rate, int $expected) {
    $converter = new PriceConverter(new FakeExchangeRateProvider([$currency => $rate]));

    expect($converter->convert(new Money(1299), $currency))->toBeMoney($expected);
})->with([
    'US dollar' => ['USD', 1.10, 1429],
    'British pound' => ['GBP', 0.85, 1104],
    'Swiss franc' => ['CHF', 0.96, 1247],
]);
