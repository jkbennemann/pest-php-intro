<?php

declare(strict_types=1);

namespace App\Billing;

/**
 * Reseller partner tiers. Each tier maps to a recurring discount rate —
 * mirrors the "Silver Partner 30%"-style pricing in our real catalogue.
 */
enum PartnerTier: string
{
    case None = 'none';
    case Silver = 'silver';
    case Gold = 'gold';

    public function discountRate(): float
    {
        return match ($this) {
            self::None => 0.0,
            self::Silver => 0.10,
            self::Gold => 0.30,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::None => 'Direct customer',
            self::Silver => 'Silver partner',
            self::Gold => 'Gold partner',
        };
    }
}
