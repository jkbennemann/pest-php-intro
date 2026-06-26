<?php

declare(strict_types=1);

use App\Billing\Interval;
use App\Billing\PartnerTier;
use App\Models\Customer;
use App\Models\Plan;

beforeEach(function () {
    $this->customer = Customer::factory()->create();
    $this->plan = Plan::factory()->pro()->create(); // €12.99 / mo
});

it('subscribes a customer to a plan', function (Interval $interval, string $expectedPrice) {
    $response = $this->postJson('/api/subscriptions', [
        'customer_id' => $this->customer->id,
        'plan_id' => $this->plan->id,
        'interval' => $interval->value,
    ]);

    $response->assertCreated()
        ->assertJsonPath('plan', 'Pro')
        ->assertJsonPath('price', $expectedPrice);

    $this->assertDatabaseHas('subscriptions', [
        'customer_id' => $this->customer->id,
        'plan_id' => $this->plan->id,
        'interval' => $interval->value,
        'status' => 'active',
    ]);
})->with([
    'monthly billing' => [Interval::Monthly, '€12.99'],
    'annual billing (2 months free)' => [Interval::Annual, '€129.90'],
]);

it('applies the partner discount to a Gold reseller', function () {
    $gold = Customer::factory()->partner(PartnerTier::Gold)->create();

    $this->postJson('/api/subscriptions', [
        'customer_id' => $gold->id,
        'plan_id' => $this->plan->id,
        'interval' => 'monthly',
    ])->assertCreated()->assertJsonPath('price', '€9.09'); // 1299 * 0.70
});

it('rejects a subscription to an unknown plan', function () {
    $this->postJson('/api/subscriptions', [
        'customer_id' => $this->customer->id,
        'plan_id' => 999,
        'interval' => 'monthly',
    ])->assertStatus(422);
});
