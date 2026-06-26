<?php

declare(strict_types=1);

namespace App\Models;

use App\Billing\Interval;
use App\Billing\Money;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $customer_id
 * @property int $plan_id
 * @property Interval $interval
 * @property string $status
 */
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    protected $fillable = ['customer_id', 'plan_id', 'interval', 'status'];

    protected function casts(): array
    {
        return ['interval' => Interval::class];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** Recurring price for this subscription, applying the customer's partner tier. */
    public function recurringPrice(): Money
    {
        return $this->plan->priceFor($this->interval, $this->customer->partner_tier);
    }
}
