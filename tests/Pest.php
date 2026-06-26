<?php

declare(strict_types=1);

use App\Billing\Interval;
use App\Billing\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case bindings
|--------------------------------------------------------------------------
| In PHPUnit every test class must `extends TestCase`. In Pest you bind a
| base class to a whole directory once, and every test file inherits it.
*/

uses(TestCase::class, RefreshDatabase::class)->in('Feature', 'Browser');
uses(TestCase::class)->in('Unit', 'Contract');

/*
|--------------------------------------------------------------------------
| Custom expectations
|--------------------------------------------------------------------------
| Domain-specific assertions that read like the business language. There is
| no concise PHPUnit equivalent without writing custom Constraint classes.
*/

expect()->extend('toBeMoney', function (?int $cents = null) {
    expect($this->value)->toBeInstanceOf(Money::class);

    if ($cents !== null) {
        expect($this->value->cents)->toBe($cents);
    }

    return $this;
});

expect()->extend('toBePositiveMrr', function () {
    expect($this->value)->toBeInstanceOf(Money::class)
        ->and($this->value->isZero())->toBeFalse();

    return $this;
});

/*
|--------------------------------------------------------------------------
| Global datasets
|--------------------------------------------------------------------------
| Named datasets can be reused across any test file with ->with('name').
*/

dataset('billing intervals', [
    'monthly' => [Interval::Monthly],
    'annual' => [Interval::Annual],
]);
