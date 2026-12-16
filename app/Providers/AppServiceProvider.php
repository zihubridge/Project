<?php

namespace App\Providers;

use App\Services\Providers\NearIntents\NearIntentsHttpClient;
use App\Services\Providers\NearIntents\NearIntentsProvider;
use App\Services\Providers\Relay\RelayProvider;
use App\Services\Providers\SwapProviderRegistry;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(NearIntentsHttpClient::class, fn () => new NearIntentsHttpClient());

        $this->app->singleton(NearIntentsProvider::class, function ($app) {
            return new NearIntentsProvider($app->make(NearIntentsHttpClient::class));
        });

        // One availability lookup per request.
        $this->app->scoped(\App\Services\Swap\AssetAvailability::class);

        $this->app->singleton(SwapProviderRegistry::class, function ($app) {
            $registry = new SwapProviderRegistry();
            $registry->register($app->make(NearIntentsProvider::class));

            // Second provider: only active once a Relay API key is configured.
            if (trim((string) config('services.relay.api_key')) !== '') {
                $registry->register(new RelayProvider());
            }

            return $registry;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        RateLimiter::for('swap-catalog', function (Request $request) {
            return Limit::perMinute(90)->by($request->ip());
        });

        RateLimiter::for('swap-quotes', function (Request $request) {
            return Limit::perMinute(45)->by($request->ip());
        });

        RateLimiter::for('swap-orders', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        // Public web pages that are not served from the page cache.
        RateLimiter::for('web-pages', function (Request $request) {
            return Limit::perMinute((int) config('cache.web_pages_per_minute', 120))->by($request->ip());
        });

        RateLimiter::for('contact-form', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });
    }
}
