<?php

declare(strict_types=1);

use App\Billing\Interval;
use App\Billing\PartnerTier;
use App\Models\Plan;

function plan(int $monthlyCents): Plan
{
    return new Plan(['name' => 'Pro', 'slug' => 'pro', 'monthly_price_cents' => $monthlyCents]);
}

it('prices a plan per billing interval', function () {
    expect(plan(1299)->priceFor(Interval::Monthly))->toBeMoney(1299)
        ->and(plan(1299)->priceFor(Interval::Annual))->toBeMoney(12990); // 10 months, 2 free
});

it('always returns positive MRR for a paid plan', function (Interval $interval) {
    expect(plan(1299)->priceFor($interval))->toBePositiveMrr();
})->with('billing intervals'); // <- reuses the named dataset from Pest.php

it('applies the reseller partner discount', function (
    PartnerTier $tier,
    int $expectedMonthlyCents,
) {
    expect(plan(1299)->priceFor(Interval::Monthly, $tier))->toBeMoney($expectedMonthlyCents);
})->with([
    'direct customer' => [PartnerTier::None, 1299],
    'silver partner -10%' => [PartnerTier::Silver, 1169],
    'gold partner -30%' => [PartnerTier::Gold, 909],
]);
