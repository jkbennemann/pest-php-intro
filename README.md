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
make setup     # composer install + migrate --seed + npm install + Playwright Chromium
make test      # the whole suite — 39 tests incl. real browser tests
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
| **Mutation testing** | `make mutate` | A 100%-line-covered suite still scores **92.86%** — one mutant survives. PHPUnit can't tell you this. |
| **Type coverage** | `make types` | 100% typed params/returns/properties, no tests executed. |
| **Browser testing (Pest 4)** | `make browser` | `tests/Browser/PlanSelectionTest.php` drives real Chromium via Playwright — clicks, device simulation, `assertNoSmoke()`. The thing PHPUnit fundamentally cannot do. |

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
app/Billing/            Money (readonly VO), Interval & PartnerTier enums, ProrationCalculator (pure logic)
app/Models/             Plan, Customer, Subscription
app/Http/Controllers/   PlanController (catalogue page), SubscriptionController (POST /api/subscriptions)
resources/views/        plans.blade.php — the page the browser test drives (has a JS interval toggle)
tests/Pest.php          uses() bindings, custom expectations, named datasets
tests/Unit/             ProrationCalculatorTest, MoneyTest, PlanPricingTest
tests/Feature/          PlanCatalogueTest, SubscribeToPlanTest
tests/Arch/             ArchTest
tests/Browser/          PlanSelectionTest  (Pest 4 + Playwright)
deck/                   Slidev presentation (slides.md)
```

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
make test            # full suite
make arch            # architecture rules only
make types           # type coverage
make browser         # real-browser tests
make mutate          # mutation testing (needs coverage driver / `herd coverage`)
make serve           # boot the app, click through /plans
make deck            # run the Slidev deck
```
