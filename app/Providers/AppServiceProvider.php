<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('tenant-api', function (Request $request) {
            $tenant = $request->attributes->get('tenant');

            return Limit::perMinute(60)->by(
                $tenant ? 'tenant:'.$tenant->id : 'ip:'.$request->ip()
            );
        });
    }
}
