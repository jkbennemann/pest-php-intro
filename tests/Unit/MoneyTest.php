<?php

declare(strict_types=1);

use App\Billing\Money;

it('builds money from euros', function () {
    expect(Money::fromEuros(12.99))->toBeMoney(1299);
});

it('adds and subtracts amounts', function () {
    expect((new Money(1299))->plus(new Money(701)))->toBeMoney(2000)
        ->and((new Money(1299))->minus(new Money(299)))->toBeMoney(1000);
});

it('clamps subtraction at zero — there is no negative money', function () {
    expect((new Money(500))->minus(new Money(900)))->toBeMoney(0);
});

it('rounds when multiplied', function () {
    // 499 cents * 0.5 = 249.5 -> rounds to 250
    expect((new Money(499))->multiplyBy(0.5))->toBeMoney(250);
});

it('formats as euros', function () {
    expect((new Money(123456))->format())->toBe('€1,234.56');
});

it('rejects negative amounts', function () {
    new Money(-1);
})->throws(InvalidArgumentException::class);

it('recognises a real recurring price as positive MRR', function () {
    expect(new Money(1299))->toBePositiveMrr()
        ->and(new Money(0))->not->toBePositiveMrr();
});
