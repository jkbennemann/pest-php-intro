<?php

declare(strict_types=1);

use App\Models\Plan;

/*
 | Pest 4's headline feature: real-browser tests that read like unit tests.
 | These drive an actual Chromium via Playwright — clicking, asserting on
 | rendered text, simulating devices, and catching JavaScript errors —
 | something PHPUnit simply cannot do.
 */

beforeEach(function () {
    Plan::factory()->pro()->create(); // Pro — €12.99/mo, €129.90/yr
    Plan::factory()->create(['name' => 'Starter', 'slug' => 'starter', 'monthly_price_cents' => 499]);
});

it('updates prices when the visitor switches billing interval', function () {
    $page = visit('/plans');

    $page->assertSee('Hosting Plans')
        ->assertSee('Pro')
        ->assertSee('€12.99')      // monthly price rendered server-side
        ->click('Annual')          // flips the toggle (client-side JS)
        ->assertSee('€129.90')     // annual price computed in the browser
        ->assertNoSmoke();         // no console errors, no JS exceptions, no broken images
});

it('renders the pricing page cleanly on a phone', function () {
    visit('/plans')
        ->on()->mobile()
        ->assertSee('Pro')
        ->assertSee('€12.99')
        ->assertNoSmoke();
});
