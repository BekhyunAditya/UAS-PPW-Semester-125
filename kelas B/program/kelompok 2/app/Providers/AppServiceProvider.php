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
        RateLimiter::for('aduan', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('login', function (Request $request) {
            $nim = strtolower(trim((string) $request->input('nim', '')));
            $accountKey = hash('sha256', $nim).'|'.$request->ip();

            return [
                Limit::perMinute(5)->by($accountKey),
                Limit::perMinute(60)->by($request->ip()),
            ];
        });
    }
}
