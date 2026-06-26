---
theme: seriph
title: Pest on Laravel 13
info: PHP Guild — testing in PHP. PestPHP and what it adds over PHPUnit.
colorSchema: light
layout: cover
transition: slide-left
mdc: true
fonts:
  sans: Nunito
  mono: Fira Code
  weights: '400,600,700,800'
---

# Pest on Laravel 13

### What it is, and what it adds over PHPUnit

<div class="pt-8 opacity-90">
PHP Guild · testing in PHP
</div>

<!--
20–25 min. Goal: by the end everyone understands how Pest differs from PHPUnit
and which standout features are worth adopting. Live demos run from the repo.
-->

---
layout: statement
---

# We already ship Pest.

## We're just not using it.

<!--
The hook. Our product-catalogue already requires pestphp/pest 3.8 — it's sitting
in composer.json right now. But all 113 test files are written in PHPUnit style:
TestCase inheritance, @test annotations, assertEquals. So this talk is not
"switch frameworks". It's "here's what's already paid for".
-->

---

# What we write today

```php
// tests/Feature/Domains/Order/OrderControllerTest.php
class OrderControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_create_an_order_with_plan_and_addon(): void
    {
        $response = $this->postJson('/api/orders', [...]);

        $this->assertEquals(201, $response->status());
        $this->assertDatabaseHas('orders', [...]);
    }
}
```

<v-click>

This already runs **on Pest**. We're paying for the engine and using none of the ergonomics.

</v-click>

<!--
This is real shape from our codebase. Class, inheritance, annotation, assertEquals.
Nothing wrong with it — but Pest is the runner underneath and we ignore everything it offers.
-->

---

# Pest *is* PHPUnit (with a better front-end)

<div class="grid grid-cols-2 gap-8 pt-6">
<div>

### PHPUnit
- The **engine**: discovery, runner, assertions
- Class-per-file, methods, annotations
- Battle-tested, everywhere

</div>
<div v-click>

### Pest
- A **layer on top** of that same engine
- Functions: `it()` / `test()` / `expect()`
- Datasets, arch, mutation, type-coverage, browser
- Adopt **file by file** — both styles coexist

</div>
</div>

<div v-click class="pt-8 text-center text-xl">

➡️ Zero big-bang migration. A Pest file and a PHPUnit file run in the same suite.

</div>

<!--
Key mental model: Pest does not replace PHPUnit, it wraps it. That's why adoption
is incremental and low-risk — you can convert one file and leave the other 112 alone.
-->

---

# Same test, two styles

<div class="grid grid-cols-2 gap-4 text-sm">
<div>

**PHPUnit**
```php
class MoneyTest extends TestCase
{
    public function test_adds_amounts(): void
    {
        $sum = (new Money(1299))
            ->plus(new Money(701));

        $this->assertSame(
            2000, $sum->cents
        );
    }
}
```

</div>
<div v-click>

**Pest**
```php
it('adds amounts', function () {
    expect(
        (new Money(1299))->plus(new Money(701))
    )->toBeMoney(2000);
});
```

</div>
</div>

<div v-click class="pt-6">

Less ceremony, a fluent **expectation API**, and `toBeMoney()` is a **custom expectation** we defined once.

</div>

<!--
Same assertion, a third of the lines. expect()->toBeMoney() reads like the domain.
We'll see where toBeMoney comes from in a moment.
-->

---
layout: section
---

# The demo app
## A reseller hosting billing slice

Plans · Subscriptions · prorated upgrades · partner-tier discounts · billing intervals

<!--
Everything from here runs against a tiny Laravel 13 app that mirrors our own domain
vocabulary so the examples feel familiar: Plan, Subscription, proration, partner tiers.
-->

---

# Expectations + datasets — the core

```php {all|1-4|10|11-19}{maxHeight:'330px'}
it('charges the prorated difference on an upgrade', function (
    int $currentCents, int $newCents,
    int $daysRemaining, int $daysInPeriod, int $expectedCents,
) {
    $charge = (new ProrationCalculator())->upgrade(
        new Money($currentCents), new Money($newCents),
        $daysRemaining, $daysInPeriod,
    );

    expect($charge)->toBeMoney($expectedCents);
})->with([
    //                           current  new   left period expected
    'half-cycle upgrade'      => [499,   1299,  15,  30,   400],
    'full-cycle upgrade'      => [499,   1299,  30,  30,   800],
    'nothing left in cycle'   => [499,   1299,   0,  30,     0],
    'a downgrade never charges' => [1299,  499,  15,  30,   0],
    'same plan is free'       => [1299,  1299,  10,  30,     0],
    'quarter-cycle to Agency' => [499,   4900,   7,  28,  1100],
]);
```

<div v-click class="pt-2 text-sm opacity-90">

One test, six named scenarios — each is its own line in the output. The PHPUnit equivalent is a `@dataProvider` method + `assertEquals` soup.

</div>

<!--
This is the single most useful Pest feature day to day. Named datasets. Adding a
pricing scenario is one line. Each row reports independently so a failure tells you
exactly which case broke.
-->

---

# Custom expectations — speak the domain

```php
// tests/Pest.php — defined once, available everywhere
expect()->extend('toBeMoney', function (?int $cents = null) {
    expect($this->value)->toBeInstanceOf(Money::class);

    if ($cents !== null) {
        expect($this->value->cents)->toBe($cents);
    }

    return $this;
});
```

<div v-click>

```php
expect($charge)->toBeMoney(400);
expect($plan->priceFor(Interval::Monthly))->toBePositiveMrr();
```

Reads like the business. No PHPUnit equivalent without writing `Constraint` classes.

</div>

<!--
Custom expectations let the test vocabulary match the domain vocabulary: MRR, money,
partner tier. They chain, they're reusable, they're defined in one place.
-->

---

# Laravel feature tests stay first-class

```php {all|1-4|6-13|14-17}{maxHeight:'340px'}
beforeEach(function () {
    $this->customer = Customer::factory()->create();
    $this->plan = Plan::factory()->pro()->create(); // €12.99/mo
});

it('subscribes a customer to a plan', function (Interval $interval, string $price) {
    $this->postJson('/api/subscriptions', [
        'customer_id' => $this->customer->id,
        'plan_id'     => $this->plan->id,
        'interval'    => $interval->value,
    ])
    ->assertCreated()
    ->assertJsonPath('price', $price);
})->with([
    'monthly billing'                => [Interval::Monthly, '€12.99'],
    'annual billing (2 months free)' => [Interval::Annual,  '€129.90'],
]);
```

<div v-click class="text-sm opacity-90 pt-2">

Same `$this->postJson`, `assertDatabaseHas`, factories you know — plus `beforeEach()` and datasets.

</div>

<!--
The Laravel testing API is unchanged — factories, HTTP assertions, RefreshDatabase.
Pest just gives you beforeEach() and datasets on top. Migration cost for feature tests: tiny.
-->

---

# Architecture testing 🧱

```php {all|1-2|4-6|8-9|11}{maxHeight:'320px'}
arch('our code declares strict types')
    ->expect('App')->toUseStrictTypes();

arch('billing is pure domain logic, decoupled from the framework')
    ->expect('App\Billing')
    ->not->toUse(['App\Http', 'Illuminate\Http', 'Illuminate\Support\Facades']);

arch('models never reach up into controllers')
    ->expect('App\Models')->not->toUse('App\Http\Controllers');

arch()->preset()->php(); // bans dd(), dump(), die(), … in one line
```

<div v-click class="pt-4 text-center">

This is the rule set we enforce **by review** in `domains/` today — now it fails the build instead.

</div>

<!--
This is the one most relevant to our codebase. Our domains/ layout has implicit
boundary rules — domains shouldn't depend on HTTP, value objects should be readonly.
arch() turns those review comments into millisecond tests. PHPUnit has nothing like it.
-->

---

# For the DDD / hexagonal folks 🛠️

Architecture tests **encode the whiteboard**: dependencies point inward, and they fail the build when they don't.

<div class="flex flex-col items-center pt-3">
<div style="border:3px solid #e11d48; border-radius:18px; padding:14px 20px; background:rgba(225,29,72,0.05); width:680px;">
<div style="color:#be123c; font-weight:700;">Infrastructure · adapters (outer ring)</div>
<div style="font-size:0.8rem; color:#475569; margin-bottom:10px;"><code>FrankfurterExchangeRateProvider</code> — implements the port · speaks HTTP</div>
<div style="border:3px solid #059669; border-radius:14px; padding:14px 20px; background:rgba(5,150,105,0.06);">
<div style="color:#047857; font-weight:700;">Domain core</div>
<div style="font-size:0.8rem; color:#475569; margin-bottom:10px;"><code>Money · PriceConverter</code> — pure logic, no framework, no vendor</div>
<div style="border:2px dashed #d97706; border-radius:10px; padding:10px 16px; background:rgba(217,119,6,0.06);">
<div style="color:#b45309; font-weight:700; font-size:0.92rem;">Port · interface — owned by the core</div>
<div style="font-size:0.78rem; color:#475569;"><code>ExchangeRateProvider</code> — defined here; the adapter outside implements it</div>
</div>
</div>
</div>
<div class="pt-4 text-base" style="max-width:720px; text-align:center;"><strong>Dependency inversion:</strong> the core <em>defines</em> the Port; the outer adapter <em>implements</em> it. Every dependency points <strong>inward</strong> — the core never references the vendor, and <code>arch()</code> makes it law.</div>
</div>

<!--
For colleagues already doing DDD or hexagonal/ports-and-adapters: this is where Pest
shines. Be precise here — the audience will catch it: the PORT is an interface OWNED BY
the core (it lives in App\Billing\Ports), NOT a separate layer between domain and infra.
Only the adapter is the outer ring. That's dependency inversion: the core declares the
interface, the outer infrastructure implements it, so all source dependencies point inward
and the domain never references the vendor. The verbal rule everyone agrees to ("the domain
mustn't know the vendor") is exactly what arch() pins down. Next slide: the actual rules.
-->

---

# The rules that hold the design together

```php {all|1-3|5-7|9-11|13-15}{maxHeight:'360px'}
arch('the domain core depends on no framework facade and no vendor')
    ->expect('App\Billing')
    ->not->toUse(['App\Infrastructure', 'Illuminate\Support\Facades']);

arch('ports are interfaces')
    ->expect('App\Billing\Ports')
    ->toBeInterfaces();

arch('vendor adapters implement a port')
    ->expect('App\Infrastructure\Billing\FrankfurterExchangeRateProvider')
    ->toImplement('App\Billing\Ports\ExchangeRateProvider');

arch('only adapters may touch the HTTP client')   // 👈 the keystone
    ->expect('Illuminate\Support\Facades\Http')
    ->toOnlyBeUsedIn('App\Infrastructure');
```

<div v-click class="pt-2 text-center text-xl">

The last rule guarantees **every call to a vendor goes through one adapter class** — the single place to fake in tests, swap the vendor, or fix a breaking change.

</div>

<!--
Walk the four rules. The keystone is the last one: nobody anywhere can call Http
except inside an adapter. That single rule is what makes API integrations safe to test,
which is the perfect bridge to the next section.
-->

---
layout: section
---

# Integrating external APIs
## without fearing the vendor

<!--
Bridge. Because of that last arch rule, every vendor lives behind one adapter.
Now: how do we make sure a vendor's accidental breaking change can't reach prod silently?
-->

---

# One vendor, one adapter class

```php {all|1-4|6-19|21-22}{maxHeight:'380px'}
// 1. The PORT — what the domain needs (no vendor in sight)
interface ExchangeRateProvider {
    public function rateFor(string $currencyCode): float;
}

// 2. The ADAPTER — the only class that knows the vendor + speaks HTTP
final readonly class FrankfurterExchangeRateProvider implements ExchangeRateProvider {
    public function rateFor(string $currencyCode): float {
        $response = Http::baseUrl($this->baseUrl)
            ->get('/latest', ['base' => 'EUR', 'symbols' => $currencyCode])
            ->throw();

        $rate = $response->json("rates.{$currencyCode}");
        if (! is_numeric($rate)) {
            throw new RuntimeException('… the vendor contract may have changed.');
        }
        return (float) $rate;
    }
}

// 3. Wire it once
$this->app->bind(ExchangeRateProvider::class, FrankfurterExchangeRateProvider::class);
```

<!--
Show the shape: port, adapter, one-line binding. The adapter is the only place that
parses the vendor payload and the only place that can break when the vendor changes.
-->

---

# Three layers of testing the integration

<div class="grid grid-cols-3 gap-4 pt-4 text-sm">
<div v-click>

### 🟢 Domain
**Fake the port**
```php
new PriceConverter(
  new FakeExchangeRateProvider(
    ['USD' => 1.10]
  )
);
```
Fast, offline, deterministic. No HTTP at all.

</div>
<div v-click>

### 🟡 Adapter
**`Http::fake()`**
```php
Http::fake([
  'api.frankfurter.app/*' =>
    Http::response(
      ['rates' => ['USD' => 1.08]]
    ),
]);
```
Pins how we parse the payload.

</div>
<div v-click>

### 🔴 Contract
**Hit the real API**
```php
Http::get('…/latest?…')
  // asserts rates.USD
  // still exists
  ->group('contract')
```
Catches vendor breaking changes.

</div>
</div>

<div v-click class="pt-6 text-center">

Everyday CI runs 🟢 + 🟡 (fast, offline). The 🔴 contract test runs **nightly**, on its own.

</div>

<!--
The mental model to leave them with. Most teams only do the middle one (Http::fake) and
think they're covered — but a fake can't notice the vendor changed. The contract test is
the missing layer. Keep it out of per-PR CI (network = flaky); run it nightly and alert.
-->

---

# A vendor breaks the contract — who notices?

<div class="grid grid-cols-2 gap-6 text-sm">
<div>

**The accident:** vendor renames `rates` → `conversion_rates` in a patch release.

Our `Http::fake()` tests still pass — they fake the *old* shape. 😱

</div>
<div v-click>

```php
it('fails loudly when the vendor drops
    the rates field by mistake', function () {
    Http::fake([/* conversion_rates */]);

    app(ExchangeRateProvider::class)
        ->rateFor('USD');
})->throws(RuntimeException::class);
```

The adapter **defends** itself: no field → throw, never a silent `0.0`.

</div>
</div>

<div v-click class="pt-4 text-center text-lg">

🔴 The nightly **contract test** is what turns red against the real API — *before* a customer is mischarged.

</div>

<!--
The punchline of the whole section. Two defenses: (1) the adapter validates the shape and
throws instead of silently returning garbage; (2) the contract test exercises the real API
on a schedule so you find out from a red build, not from a billing incident.
-->

---
layout: statement
---

# Your green suite is lying to you

## `pest --mutate`

<!--
Transition to the demo that surprises people. 100% line coverage tells you code RAN,
not that your assertions would CATCH a bug. Mutation testing proves it.
-->

---

# Mutation testing — live 🎤

<div class="grid grid-cols-2 gap-6">
<div>

Pest changes your code (`<=` → `<`, `+` → `-`, `return $x` → `return null`) and re-runs the tests.

- Mutant **caught** → good test ✅
- Mutant **survives** → blind spot 🕳️

</div>
<div>

```bash
herd coverage ./vendor/bin/pest --mutate \
  --path=app/Billing/ProrationCalculator.php
```

```
Mutations: 1 untested, 13 tested
Score: 92.86%
```

</div>
</div>

<div v-click class="pt-4">

100% line coverage — yet a mutant on the `daysInPeriod` boundary **survives**. Add one dataset row → **100%**. *(live)*

</div>

<!--
LIVE: run `make mutate`. Show 92.86% and the surviving mutant ( <= 0  ->  <= 1 ).
Then open ProrationCalculatorTest, un-comment the 'single-day period' row, re-run, hit 100%.
This is the "aha" moment — coverage said 100%, mutation said 92.86%. Unique to Pest in PHP.
-->

---

# Type coverage 📐

```bash
./vendor/bin/pest --type-coverage
```

```{4}
app/Billing/Money.php .............................. 100%
app/Billing/ProrationCalculator.php ................ 100%
app/Models/Subscription.php ........................ 100%
…                                          Total: 100.0 %
```

A separate metric from *test* coverage: **how much of your code is typed** (params, returns, properties). No execution required.

<!--
Quick one. Different axis from line coverage. Great as a CI gate to stop untyped code
creeping in. `--type-coverage --min=100` fails the build below threshold.
-->

---
layout: statement
---

# The one PHPUnit can't touch

## Real browser tests — `Pest 4`

<!--
The finale. Pest 4 (Aug 2025) added browser testing via Playwright. Tests that read
like unit tests but drive a real Chromium. PHPUnit has no answer to this.
-->

---

# Browser testing — live finale 🎭

```php {all|4-5|6-9|13-16}{maxHeight:'360px'}
it('updates prices when the visitor switches billing interval', function () {
    Plan::factory()->pro()->create();

    visit('/plans')
        ->assertSee('Hosting Plans')
        ->assertSee('€12.99')   // monthly, server-rendered
        ->click('Annual')       // client-side JS toggle
        ->assertSee('€129.90')  // recomputed in the browser
        ->assertNoSmoke();      // no JS errors / console / broken images
});

it('renders cleanly on a phone', function () {
    visit('/plans')
        ->on()->mobile()
        ->assertSee('€12.99')
        ->assertNoSmoke();
});
```

<!--
LIVE: run `make browser`. Real Chromium via Playwright. Point out: same expect() feel,
device simulation on()->mobile() / on()->iPhone15(), assertNoSmoke() catches console
errors and broken images for free. Also supports visual snapshots and --shard for CI.
-->

---

# The one feature we *already* use ⚡

`product-catalogue` runs `pest --parallel` in CI — it's the reason our pipeline is fast.

<div class="grid grid-cols-2 gap-6 pt-4 text-sm">
<div>

```bash
./vendor/bin/pest --parallel
```

- Spreads tests across **CPU cores** (ParaTest under the hood)
- Laravel gives each worker its **own test database** (`TEST_TOKEN`)
- Scales with suite size — this 52-test demo: `3.6s → 2.8s`; a 1,000-test suite is the real payoff

</div>
<div v-click>

**Pest 4 adds sharding:**
```bash
pest --shard=1/4   # CI machine 1 of 4
```

- Split the suite across **machines**, not just cores
- Browser tests parallelise too
- `parallel` (within a box) × `shard` (across boxes)

</div>
</div>

<div v-click class="pt-5 text-center">

⚠️ The price of admission: tests must be **isolated** — no order dependence, no shared global state.

</div>

<!--
The callback that ties the whole talk together: parallel is the ONE Pest feature we already
rely on — and we adopted it purely for speed, without touching the ergonomics. Be honest about
the numbers: on this tiny demo the win is small (process bootstrap dominates); the payoff scales
with suite size, which is exactly why our big product-catalogue suite benefits. Sharding (Pest 4)
is the next lever for CI: parallel uses the cores on one machine, shard fans across machines.
The catch with both: test isolation — flaky, order-dependent tests surface immediately.
-->

---

# How we'd adopt it (no big bang)

<div class="text-lg leading-relaxed pt-4">

1. It's **already installed**. Nothing to add.
2. New tests → write them in Pest. Old tests keep running untouched.
3. Add an **arch test** for our `domains/` boundaries — instant value.
4. Turn on **type coverage** as a CI gate.
5. Try **mutation testing** on one critical service (billing, pricing).
6. Pilot **browser tests** for one high-value flow.

</div>

<div v-click class="pt-6 text-center opacity-90">

`./vendor/bin/pest --init` converts a project; `pest --drift` helps migrate PHPUnit files.

</div>

<!--
The honest, low-risk path. Nobody has to rewrite 113 files. The wins (arch, type coverage,
mutation) are additive and independent.
-->

---

# Honest take — when *not* to bother

- A large, stable PHPUnit suite that nobody touches → leave it.
- Team allergic to closures / "magic" → the `expect()` style is a taste cost.
- You only need plain unit tests → PHPUnit alone is completely fine.

<div v-click class="pt-6">

**But:** arch tests, mutation testing, type coverage and browser testing are reasons to *want* Pest — not just nicer syntax.

</div>

<!--
Be balanced so it doesn't sound like a sales pitch. The syntax is a preference. The
extra capabilities (arch / mutate / type-coverage / browser) are the real argument.
-->

---

# Quick start — in your own project 🚀

```bash
# 1. Install Pest — runs alongside an existing PHPUnit suite
composer require pestphp/pest --dev --with-all-dependencies
./vendor/bin/pest --init          # scaffolds tests/Pest.php + phpunit.xml

# 2. Add the plugins you want (arch is built in)
composer require --dev \
  pestphp/pest-plugin-laravel \
  pestphp/pest-plugin-mutate \
  pestphp/pest-plugin-type-coverage \
  pestphp/pest-plugin-browser

# 3. Browser testing only: install the Playwright runtime
npm install playwright && npx playwright install chromium
```

<div class="grid grid-cols-2 gap-6 pt-2 text-sm">
<div>

Your first test:
```php
it('works', fn () => expect(true)->toBeTrue());
```

</div>
<div>

📖 **Docs:** [pestphp.com/docs](https://pestphp.com/docs)
🌐 **Browser testing:** [pestphp.com/docs/browser-testing](https://pestphp.com/docs/browser-testing)

</div>
</div>

<!--
The "you can do this Monday" slide. Point out: step 1 alone is enough — Pest runs next to
your existing PHPUnit tests immediately. Plugins are opt-in. Browser is the only one that
needs the Node/Playwright runtime. Everything here is on pestphp.com/docs.
-->

---
layout: center
class: text-center
---

# Try it

The whole demo repo is yours to clone:

```bash
git clone https://github.com/jkbennemann/pest-php-intro && cd pest-php-intro
make setup     # deps + db + Playwright
make test      # 51 green + 1 skipped (live contract), incl. real browser tests
make mutate    # 92.86% → fix it live → 100%
```

<div class="pt-6 text-xl">

🔗 **github.com/jkbennemann/pest-php-intro**

</div>

<div class="pt-4 opacity-90">

📖 [pestphp.com/docs](https://pestphp.com/docs) · Pest 4 · Laravel 13

</div>

<div class="pt-6 text-2xl">

Questions? 🐛➡️✅

</div>

<!--
Land it: everything shown is in the repo, runnable with make targets. Share the repo link.
Thank the guild.
-->
