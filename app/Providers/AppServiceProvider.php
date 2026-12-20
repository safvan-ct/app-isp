<?php
namespace App\Providers;

use App\Enums\ApiRefusalReason;
use App\Http\Middleware\WatchApi;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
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
            $refuse  = fn(ApiRefusalReason $reason) => function ($request, array $headers) use ($reason) {
                WatchApi::note($request, $reason);
                throw new ThrottleRequestsException('Too Many Attempts.', null, $headers);
            };

            return array_values(array_filter([
                config('api.per_minute') > 0 ? Limit::perMinute(config('api.per_minute'))->by("minute:$visitor")->response($refuse(ApiRefusalReason::MINUTE)) : null,
                config('api.per_day') > 0 ? Limit::perDay(config('api.per_day'))->by("day:$visitor")->response($refuse(ApiRefusalReason::DAY)) : null,
            ]));
        });
    }
}
