<?php

declare(strict_types=1);

namespace App\Billing;

use InvalidArgumentException;

/**
 * Calculates the amount due when a customer upgrades mid-cycle.
 *
 * The customer is credited for the unused portion of their current plan and
 * charged the prorated cost of the new plan for the days remaining in the
 * billing period. Pure, dependency-free logic — the ideal target for
 * data-driven tests (`->with(...)`) and mutation testing (`pest --mutate`).
 */
final readonly class ProrationCalculator
{
    public function upgrade(
        Money $currentPlanPrice,
        Money $newPlanPrice,
        int $daysRemaining,
        int $daysInPeriod,
    ): Money {
        if ($daysInPeriod <= 0) {
            throw new InvalidArgumentException('Billing period must contain at least one day.');
        }

        if ($daysRemaining < 0 || $daysRemaining > $daysInPeriod) {
            throw new InvalidArgumentException('Days remaining must fall within the billing period.');
        }

        $ratio = $daysRemaining / $daysInPeriod;

        $unusedCredit = $currentPlanPrice->multiplyBy($ratio);
        $newCharge = $newPlanPrice->multiplyBy($ratio);

        // minus() clamps at zero, so a "downgrade" never yields a negative charge.
        return $newCharge->minus($unusedCredit);
    }
}
