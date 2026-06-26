# Pest on Laravel 13 — PHP Guild demo

A small, fully runnable **Laravel 13 + Pest 4** app built for a 20–25 min PHP Guild talk on
testing in PHP. It demonstrates what **Pest** adds over **PHPUnit**, using a domain that mirrors
our own product catalogue: **reseller hosting billing** — plans, subscriptions, prorated
upgrades, partner-tier discounts and billing intervals.

> **The premise:** our `product-catalogue` already requires `pestphp/pest`, yet every test is
> written in PHPUnit style (`TestCase` inheritance, `@test`, `assertEquals`). Pest *runs on*
> PHPUnit, so everything below is available today, adoptable file by file, at zero migration cost.

---

## Quick start

```bash
git clone https://github.com/jkbennemann/pest-php-intro && cd pest-php-intro
make setup     # composer install + migrate --seed + npm install + Playwright Chromium
make test      # the whole suite — 52 tests (51 green + 1 skipped live contract)
```

Requirements: PHP 8.3+, Composer, Node 18+. Coverage-based features (mutation testing) use the
`herd coverage` proxy on [Laravel Herd](https://herd.laravel.com); with another setup, enable
Xdebug or PCOV instead.

---

## The things to show (and why they beat PHPUnit)

| Demo | Command | What it proves |
|------|---------|----------------|
| **Expectations + datasets** | `make test` | `tests/Unit/ProrationCalculatorTest.php` — 6 pricing scenarios as one readable test. PHPUnit needs a `@dataProvider` + `assertEquals`. |
| **Custom expectations** | `make test` | `expect()->toBeMoney()` / `toBePositiveMrr()` defined once in `tests/Pest.php`. No PHPUnit equivalent without `Constraint` classes. |
| **Architecture tests** | `make arch` | `tests/Arch/ArchTest.php` enforces domain boundaries (`App\Billing` can't depend on HTTP), strict types, no `dd()`. Maps directly to our `domains/` layout. |
| **Hexagonal rules** | `make arch` | Same file: ports are interfaces, adapters implement them, **only adapters may call `Http`** — dependencies point inward. The whiteboard, enforced. |
| **API contract testing** | `make contract` | `tests/Contract/` hits the **real** vendor API to verify its response shape still matches what our adapter reads — catches a vendor's accidental breaking change. |
| **Mutation testing** | `make mutate` | A 100%-line-covered suite still scores **92.86%** — one mutant survives. PHPUnit can't tell you this. |
| **Type coverage** | `make types` | 100% typed params/returns/properties, no tests executed. |
| **Browser testing (Pest 4)** | `make browser` | `tests/Browser/PlanSelectionTest.php` drives real Chromium via Playwright — clicks, device simulation, `assertNoSmoke()`. The thing PHPUnit fundamentally cannot do. |
| **Parallel testing** | `make parallel` | `pest --parallel` spreads tests across CPU cores (ParaTest) — the one feature `product-catalogue` already uses to keep CI fast. Pest 4 adds `--shard` for fanning across machines. |

---

## 🎤 The mutation-testing live moment

```bash
make mutate
# Mutations: 1 untested, 13 tested — Score: 92.86%
# Surviving mutant on app/Billing/ProrationCalculator.php line 25:  <= 0  →  <= 1
```

Then, on stage, open `tests/Unit/ProrationCalculatorTest.php` and un-comment the documented row:

```php
'single-day period' => [499, 1299, 1, 1, 800],
```

Re-run `make mutate` → **Score: 100.00%**. Coverage said "done"; mutation testing found the gap.

---

## Project map

```
app/Billing/                       Domain core — Money (readonly VO), Interval & PartnerTier enums,
                                   ProrationCalculator & PriceConverter (pure logic)
app/Billing/Ports/                 ExchangeRateProvider — the hexagonal PORT (interface)
app/Infrastructure/Billing/        FrankfurterExchangeRateProvider — the ADAPTER (the only HTTP caller)
app/Models/                        Plan, Customer, Subscription
app/Http/Controllers/              PlanController (catalogue page), SubscriptionController (POST /api/subscriptions)
resources/views/                   plans.blade.php — the page the browser test drives (JS interval toggle)
tests/Pest.php                     uses() bindings, custom expectations, named datasets
tests/Fakes/                       FakeExchangeRateProvider — in-memory adapter for fast tests
tests/Unit/                        ProrationCalculatorTest, MoneyTest, PlanPricingTest, PriceConverterTest
tests/Feature/                     PlanCatalogueTest, SubscribeToPlanTest, ExchangeRateAdapterTest
tests/Arch/                        ArchTest — boundaries + hexagonal/ports-and-adapters rules
tests/Contract/                    ExchangeRateApiContractTest — live vendor contract (skipped by default)
tests/Browser/                     PlanSelectionTest  (Pest 4 + Playwright)
deck/                              Slidev presentation (slides.md)
```

## Hexagonal architecture + safe API integrations

The exchange-rate feature is a deliberate **ports & adapters** slice:

- **Port** (`app/Billing/Ports/ExchangeRateProvider.php`) — the interface the domain depends on.
- **Adapter** (`app/Infrastructure/Billing/FrankfurterExchangeRateProvider.php`) — the only class that
  knows the vendor URL and parses its payload; the only class allowed to call `Http`.
- **Architecture tests** make that law: `arch('only adapters may touch the HTTP client')`. So every
  call to the vendor goes through that one adapter class — the single place to fake in tests, swap the
  vendor, or fix a breaking change.

That adapter is tested at three levels:

1. **Domain** — fake the port (`tests/Unit/PriceConverterTest.php`): fast, offline, deterministic.
2. **Adapter** — `Http::fake()` (`tests/Feature/ExchangeRateAdapterTest.php`): pins how we parse the payload,
   including failing loudly when the vendor drops a field.
3. **Contract** — the **real** API (`tests/Contract/`): asserts the vendor still returns `rates.<code>`.
   Skipped by default; run nightly with `make contract`. **This is what catches a vendor's accidental
   breaking change before your customers do.**

## The slide deck

```bash
make deck      # http://localhost:3030  (press `o` for overview, `p` for presenter mode + notes)
```

Export a PDF fallback for screen-sharing: `cd deck && npm run export` (installs `playwright-chromium` on first run).

---

## How we'd adopt this in `product-catalogue` (no big bang)

1. It's already installed — nothing to add.
2. Write **new** tests in Pest; the existing PHPUnit files keep running in the same suite.
3. Add an **arch test** for the `domains/` boundaries — immediate, independent value.
4. Add `pest --type-coverage --min=...` as a CI gate.
5. Run `pest --mutate` on one critical service (billing / pricing) to find weak assertions.
6. Pilot a **browser test** on one high-value flow.

`./vendor/bin/pest --init` scaffolds Pest in an existing project; both styles coexist indefinitely.

---

## Command cheat-sheet

```bash
make test            # full suite (contract tests auto-skip → all green offline)
make parallel        # full suite across CPU cores (pest --parallel)
make arch            # architecture + hexagonal rules only
make types           # type coverage
make browser         # real-browser tests
make contract        # live vendor contract tests (hits the real API)
make mutate          # mutation testing (needs coverage driver / `herd coverage`)
make serve           # boot the app, click through /plans
make deck            # run the Slidev deck
```

## Resources

- **Pest docs:** https://pestphp.com/docs
- **Pest 4 / browser testing:** https://pestphp.com/docs/browser-testing
- **Install in your own project:** `composer require pestphp/pest --dev --with-all-dependencies && ./vendor/bin/pest --init`
