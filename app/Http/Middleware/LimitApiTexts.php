<?php

namespace App\Http\Middleware;

use App\Enums\ApiRefusalReason;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/** Limits how many hadiths and verses one visitor can load in a day (config/api.php). */
class LimitApiTexts
{
    public function handle(Request $request, Closure $next): Response
    {
        $limit = config('api.texts_per_day');
        $key   = 'api-texts:' . $request->ip();

        if ($limit > 0 && RateLimiter::tooManyAttempts($key, $limit)) {
            WatchApi::note($request, ApiRefusalReason::TEXTS);
            throw new TooManyRequestsHttpException(RateLimiter::availableIn($key), 'Too Many Attempts.');
        }

        $response = $next($request);

        if ($limit > 0 && $response instanceof JsonResponse && $response->isSuccessful()) {
            $count = count($response->getData(true)['verses']['data'] ?? []);

            if ($count > 0) {
                RateLimiter::increment($key, 86400, $count);
            }
        }

        return $response;
    }
}
