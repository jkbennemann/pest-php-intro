<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    protected $model = Plan::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->randomElement(['Starter', 'Pro', 'Agency', 'Scale']);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'monthly_price_cents' => $this->faker->numberBetween(499, 4900),
        ];
    }

    public function pro(): static
    {
        return $this->state(['name' => 'Pro', 'slug' => 'pro', 'monthly_price_cents' => 1299]);
    }
}
