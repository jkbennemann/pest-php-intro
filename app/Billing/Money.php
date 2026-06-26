<?php

declare(strict_types=1);

namespace App\Billing;

use InvalidArgumentException;

/**
 * An immutable money value object stored as integer cents (EUR).
 *
 * Deliberately small and fully typed: this is our showcase target for
 * `pest --type-coverage` (100% typed) and `pest --mutate` (every branch
 * below is a mutant the suite must catch).
 */
final readonly class Money
{
    public function __construct(public int $cents)
    {
        if ($cents < 0) {
            throw new InvalidArgumentException('Money cannot be negative.');
        }
    }

    public static function fromEuros(float $euros): self
    {
        return new self((int) round($euros * 100));
    }

    public function plus(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    /** Subtraction is clamped at zero — there is no negative money (e.g. an over-credit on a downgrade). */
    public function minus(self $other): self
    {
        return new self(max(0, $this->cents - $other->cents));
    }

    public function multiplyBy(float $factor): self
    {
        return new self((int) round($this->cents * $factor));
    }

    public function isZero(): bool
    {
        return $this->cents === 0;
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    public function format(): string
    {
        return '€'.number_format($this->cents / 100, 2, '.', ',');
    }
}
