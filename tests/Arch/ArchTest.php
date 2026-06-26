<?php

declare(strict_types=1);

/*
 | Architecture tests encode the rules a reviewer would otherwise enforce by
 | hand. They run in milliseconds and fail the build the moment a dependency
 | points the wrong way — there is no PHPUnit equivalent for this.
 |
 | These mirror the kind of boundaries our product-catalogue `domains/` layout
 | already relies on, but never asserts.
 */

arch('our code declares strict types')
    ->expect('App')
    ->toUseStrictTypes();

arch('no debugging statements ever ship')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'die', 'exit'])
    ->not->toBeUsed();

arch('billing is pure domain logic, decoupled from the framework')
    ->expect('App\Billing')
    ->not->toUse(['App\Http', 'Illuminate\Http', 'Illuminate\Support\Facades']);

arch('models never reach up into controllers')
    ->expect('App\Models')
    ->not->toUse('App\Http\Controllers');

arch('controllers are named consistently')
    ->expect('App\Http\Controllers')
    ->toHaveSuffix('Controller');

arch('the Money and calculator value objects are immutable')
    ->expect('App\Billing\Money')->toBeReadonly()
    ->and('App\Billing\ProrationCalculator')->toBeReadonly();

arch('billing enums are backed enums')
    ->expect('App\Billing\Interval')->toBeEnum()
    ->and('App\Billing\PartnerTier')->toBeEnum();

// A bundled preset bans a whole category of smells in one line.
arch()->preset()->php();

/*
 |--------------------------------------------------------------------------
 | Hexagonal architecture / ports & adapters
 |--------------------------------------------------------------------------
 | These encode the design decisions a DDD / hexagonal team makes on a
 | whiteboard — and make the build fail the moment a dependency points the
 | wrong way. Together they force every vendor behind a single adapter class.
 */

arch('the domain core depends on no framework facade and no vendor adapter')
    ->expect('App\Billing')
    ->not->toUse(['App\Http', 'App\Infrastructure', 'Illuminate\Http', 'Illuminate\Support\Facades']);

arch('ports are interfaces')
    ->expect('App\Billing\Ports')
    ->toBeInterfaces();

arch('vendor adapters implement a port')
    ->expect('App\Infrastructure\Billing\FrankfurterExchangeRateProvider')
    ->toImplement('App\Billing\Ports\ExchangeRateProvider');

// The keystone for safe API integrations: nothing may call the HTTP client
// except an adapter, so every vendor call goes through one class you can fake in
// tests and pin with a contract test.
arch('only adapters may touch the HTTP client')
    ->expect('Illuminate\Support\Facades\Http')
    ->toOnlyBeUsedIn('App\Infrastructure');

// Dependencies point inward: the wiring layer may know the adapter, the domain may not.
arch('the concrete adapter is referenced only where it is wired up')
    ->expect('App\Infrastructure\Billing\FrankfurterExchangeRateProvider')
    ->toOnlyBeUsedIn('App\Providers');
