<?php

declare(strict_types=1);

use App\Models\Plan;

it('shows the plans on the catalogue page', function () {
    Plan::factory()->pro()->create();
    Plan::factory()->create(['name' => 'Starter', 'slug' => 'starter', 'monthly_price_cents' => 499]);

    $this->get('/plans')
        ->assertOk()
        ->assertSee('Hosting Plans')
        ->assertSee('Pro')
        ->assertSee('€12.99')
        ->assertSee('Starter');
});

it('redirects the root to the catalogue', function () {
    $this->get('/')->assertRedirect('/plans');
});
