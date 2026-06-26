<?php

declare(strict_types=1);

use App\Billing\Money;
use App\Billing\ProrationCalculator;

/*
 | The whole point of this file: in PHPUnit, the six scenarios below are a
 | verbose `@dataProvider` method plus `assertEquals` calls. In Pest they are
 | one readable test fed by an inline, named dataset. Each row shows up as its
 | own line in the test output.
 */

it('charges the prorated difference on an upgrade', function (
    int $currentCents,
    int $newCents,
    int $daysRemaining,
    int $daysInPeriod,
    int $expectedCents,
) {
    $charge = (new ProrationCalculator())->upgrade(
        currentPlanPrice: new Money($currentCents),
        newPlanPrice: new Money($newCents),
        daysRemaining: $daysRemaining,
        daysInPeriod: $daysInPeriod,
    );

    expect($charge)->toBeMoney($expectedCents);
})->with([
    //                           current  new   left  period  expected
    'half-cycle upgrade' => [499, 1299, 15, 30, 400],
    'full-cycle upgrade' => [499, 1299, 30, 30, 800],
    'nothing left in the cycle' => [499, 1299, 0, 30, 0],
    'a downgrade never charges' => [1299, 499, 15, 30, 0],
    'same plan is free' => [1299, 1299, 10, 30, 0],
    'quarter-cycle to Agency' => [499, 4900, 7, 28, 1100],
]);

it('never returns negative money, even on a steep downgrade', function () {
    $charge = (new ProrationCalculator())->upgrade(new Money(5000), new Money(1000), 10, 30);

    expect($charge)
        ->toBeMoney()
        ->and($charge->cents)->toBeGreaterThanOrEqual(0);
});

it('rejects an empty billing period', function () {
    (new ProrationCalculator())->upgrade(new Money(100), new Money(200), 0, 0);
})->throws(InvalidArgumentException::class, 'Billing period must contain at least one day.');

it('rejects days outside the billing period', function (int $daysRemaining) {
    (new ProrationCalculator())->upgrade(new Money(100), new Money(200), $daysRemaining, 30);
})->throws(InvalidArgumentException::class, 'Days remaining must fall within the billing period.')
    ->with([-1, 31]);

/*
 | 🎤 LIVE DEMO (mutation testing): this suite is 100% line-covered yet
 | `herd coverage vendor/bin/pest --mutate --path=app/Billing` reports ~92.86% —
 | one mutant survives because no test pins the `daysInPeriod` lower boundary.
 | During the talk, un-comment the row below and re-run to watch the score hit 100%.
 |
 | ->with([
 |     ...,
 |     'single-day period' => [499, 1299, 1, 1, 800],
 | ]);
 */
