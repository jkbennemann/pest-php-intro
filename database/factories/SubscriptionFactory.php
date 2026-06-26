<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Billing\Interval;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'plan_id' => Plan::factory(),
            'interval' => Interval::Monthly,
            'status' => 'active',
        ];
    }

    public function annual(): static
    {
        return $this->state(['interval' => Interval::Annual]);
    }
}
