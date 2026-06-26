# One-keystroke demo targets for the PHP Guild talk.
# Mutation testing + type coverage need a coverage driver; on Laravel Herd the
# `herd coverage` proxy enables Xdebug coverage for a single command.

HERD ?= herd

.PHONY: setup test parallel types arch browser contract mutate deck pdf serve

## Install everything (PHP deps, DB, Playwright browser)
setup:
	composer install
	php artisan migrate --seed
	npm install
	npx playwright install chromium

## The whole suite (Unit + Feature + Arch + Browser)
test:
	./vendor/bin/pest

## The whole suite across CPU cores — what product-catalogue uses to keep CI fast
parallel:
	./vendor/bin/pest --parallel

## 100% type coverage report (no tests executed)
types:
	./vendor/bin/pest --type-coverage

## Architecture rules only
arch:
	./vendor/bin/pest --testsuite=Arch

## Real-browser tests (Pest 4 + Playwright)
browser:
	./vendor/bin/pest --testsuite=Browser

## Live vendor contract tests — hits the real API (run nightly, not per-PR)
contract:
	CONTRACT_TESTS=true ./vendor/bin/pest --group=contract

## Mutation testing on the proration logic — reports 92.86% (one survivor by design)
mutate:
	$(HERD) coverage ./vendor/bin/pest --mutate --path=app/Billing/ProrationCalculator.php --testsuite=Unit

## Run the Slidev deck at http://localhost:3030
deck:
	cd deck && npm install && npm run dev

## Export the deck to deck/pest-php-intro.pdf (light mode, with click steps)
pdf:
	cd deck && npm run export

## Boot the app so you can click through /plans live
serve:
	php artisan serve
