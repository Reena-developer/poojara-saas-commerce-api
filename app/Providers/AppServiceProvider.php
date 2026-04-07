<?php

namespace App\Providers;

use App\Services\TenantManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantManager::class);
    }

    public function boot(): void
    {
        $this->configureRateLimiting();
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('admin', function (Request $request) {
            return Limit::perMinute(120)
                ->by($request->user()?->id ?: $request->ip())
                ->response(fn () => response()->json([
                    'success' => false,
                    'message' => 'Too many requests. Admin limit: 120 per minute.',
                    'errors'  => [],
                ], 429));
        });

        RateLimiter::for('merchant', function (Request $request) {
            return Limit::perMinute(60)
                ->by($request->user()?->id ?: $request->ip())
                ->response(fn () => response()->json([
                    'success' => false,
                    'message' => 'Too many requests. Merchant limit: 60 per minute.',
                    'errors'  => [],
                ], 429));
        });

        RateLimiter::for('merchant-import', function (Request $request) {
            return Limit::perMinute(5)
                ->by($request->user()?->id ?: $request->ip())
                ->response(fn () => response()->json([
                    'success' => false,
                    'message' => 'Import limit: 5 per minute.',
                    'errors'  => [],
                ], 429));
        });

        RateLimiter::for('customer', function (Request $request) {
            return Limit::perMinute(30)
                ->by($request->user()?->id ?: $request->ip())
                ->response(fn () => response()->json([
                    'success' => false,
                    'message' => 'Too many requests. Customer limit: 30 per minute.',
                    'errors'  => [],
                ], 429));
        });

        RateLimiter::for('customer-orders', function (Request $request) {
            return Limit::perMinute(10)
                ->by($request->user()?->id ?: $request->ip())
                ->response(fn () => response()->json([
                    'success' => false,
                    'message' => 'Order limit: 10 per minute.',
                    'errors'  => [],
                ], 429));
        });

        RateLimiter::for('public', function (Request $request) {
            return Limit::perMinute(20)
                ->by($request->ip())
                ->response(fn () => response()->json([
                    'success' => false,
                    'message' => 'Too many requests. Public limit: 20 per minute.',
                    'errors'  => [],
                ], 429));
        });
    }
}