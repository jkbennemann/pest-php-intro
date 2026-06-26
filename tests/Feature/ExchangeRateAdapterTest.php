<?php

declare(strict_types=1);

use App\Billing\Ports\ExchangeRateProvider;
use Illuminate\Support\Facades\Http;

/*
 | Tests the vendor ADAPTER against a faked HTTP response. Fast, offline, and it
 | pins how we parse the vendor's payload — including how we behave when the
 | vendor ships a breaking change.
 */

it('parses the Frankfurter response into a rate', function () {
    Http::fake([
        'api.frankfurter.app/*' => Http::response([
            'amount' => 1.0,
            'base' => 'EUR',
            'date' => '2026-06-26',
            'rates' => ['USD' => 1.0764],
        ]),
    ]);

    expect(app(ExchangeRateProvider::class)->rateFor('USD'))->toBe(1.0764);
});

it('calls the vendor with the right query', function () {
    Http::fake(['api.frankfurter.app/*' => Http::response(['rates' => ['USD' => 1.0764]])]);

    app(ExchangeRateProvider::class)->rateFor('USD');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'base=EUR')
        && str_contains($request->url(), 'symbols=USD'));
});

it('fails loudly when the vendor drops the rates field by mistake', function () {
    // The vendor accidentally renamed `rates` -> `conversion_rates` in a release.
    Http::fake([
        'api.frankfurter.app/*' => Http::response([
            'base' => 'EUR',
            'conversion_rates' => ['USD' => 1.0764],
        ]),
    ]);

    app(ExchangeRateProvider::class)->rateFor('USD');
})->throws(RuntimeException::class, 'contract may have changed');
