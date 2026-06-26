<?php

declare(strict_types=1);

namespace App\Models;

use App\Billing\Interval;
use App\Billing\Money;
use App\Billing\PartnerTier;
use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property int $monthly_price_cents
 */
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'monthly_price_cents'];

    /** Price for the given interval, after any reseller partner discount. */
    public function priceFor(Interval $interval, PartnerTier $tier = PartnerTier::None): Money
    {
        $base = new Money($this->monthly_price_cents);

        $forInterval = match ($interval) {
            Interval::Monthly => $base,
            Interval::Annual => $base->multiplyBy($interval->billedMonths()),
        };

        return $forInterval->multiplyBy(1 - $tier->discountRate());
    }
}
