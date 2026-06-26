<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Billing\PartnerTier;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company(),
            'email' => $this->faker->unique()->safeEmail(),
            'partner_tier' => PartnerTier::None,
        ];
    }

    public function partner(PartnerTier $tier): static
    {
        return $this->state(['partner_tier' => $tier]);
    }
}
