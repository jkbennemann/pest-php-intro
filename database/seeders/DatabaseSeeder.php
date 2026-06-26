<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            ['name' => 'Starter', 'slug' => 'starter', 'monthly_price_cents' => 499],
            ['name' => 'Pro', 'slug' => 'pro', 'monthly_price_cents' => 1299],
            ['name' => 'Agency', 'slug' => 'agency', 'monthly_price_cents' => 4900],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(['slug' => $plan['slug']], $plan);
        }
    }
}
