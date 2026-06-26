<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;

/*
 | CONTRACT TEST — the one that catches a vendor breaking change.
 |
 | Every other test fakes the vendor. This one hits the REAL Frankfurter API and
 | asserts the response still has the shape our adapter relies on (`rates.<code>`).
 | If the vendor renames or drops that field, this test goes red.
 |
 | It does NOT run in normal CI (it needs network and would be flaky on every PR).
 | It is skipped unless CONTRACT_TESTS=true and tagged `contract`, so you run it on
 | its own schedule — e.g. nightly — and get alerted before your users do.
 |
 |   CONTRACT_TESTS=true ./vendor/bin/pest --group=contract
 */

it('still exposes rates.USD for a EUR base', function () {
    $response = Http::get('https://api.frankfurter.app/latest', ['base' => 'EUR', 'symbols' => 'USD']);

    expect($response->successful())->toBeTrue()
        ->and($response->json())->toHaveKeys(['base', 'rates'])
        ->and($response->json('base'))->toBe('EUR')
        ->and($response->json('rates.USD'))->toBeGreaterThan(0); // the exact field the adapter reads
})->group('contract')->skip(
    fn () => ! env('CONTRACT_TESTS'),
    'Live vendor contract test — run with CONTRACT_TESTS=true (e.g. nightly CI).',
);
