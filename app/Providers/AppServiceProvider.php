<?php
namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Pagination\Paginator;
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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
        Paginator::useBootstrapFive();

        RateLimiter::for('api', function ($request) {
            $visitor = $request->user()?->id ?: $request->ip();

            return array_values(array_filter([
                config('api.per_minute') > 0 ? Limit::perMinute(config('api.per_minute'))->by("minute:$visitor") : null,
                config('api.per_day') > 0 ? Limit::perDay(config('api.per_day'))->by("day:$visitor") : null,
            ]));
        });
    }
}
