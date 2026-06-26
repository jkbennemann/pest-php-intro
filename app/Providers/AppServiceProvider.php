<?php

declare(strict_types=1);

namespace App\Providers;

use App\Billing\Ports\ExchangeRateProvider;
use App\Infrastructure\Billing\FrankfurterExchangeRateProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Wire the port to its vendor adapter. Swap this one line to change vendors.
        $this->app->bind(ExchangeRateProvider::class, FrankfurterExchangeRateProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
