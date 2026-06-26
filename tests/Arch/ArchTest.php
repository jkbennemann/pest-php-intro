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
