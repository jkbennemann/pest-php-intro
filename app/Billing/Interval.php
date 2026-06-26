<?php

declare(strict_types=1);

namespace App\Billing;

/**
 * Billing interval. Annual billing bills 12 months but charges only 10
 * ("2 months free") — a common hosting/SaaS incentive.
 */
enum Interval: string
{
    case Monthly = 'monthly';
    case Annual = 'annual';

    public function months(): int
    {
        return match ($this) {
            self::Monthly => 1,
            self::Annual => 12,
        };
    }

    /** Number of monthly units actually charged for this interval. */
    public function billedMonths(): int
    {
        return match ($this) {
            self::Monthly => 1,
            self::Annual => 10,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Monthly',
            self::Annual => 'Annual (2 months free)',
        };
    }
}
