<?php
namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Throwable;

class ApiService
{
    /** How often a request is repeated when the source says "too many requests". */
    private const MAX_WAITS = 3;

    /** Seconds to wait when the source does not say how long. Limits usually count per minute. */
    private const DEFAULT_WAIT = 60;

    public function get($url, array $headers = [])
    {
        for ($waits = 0; ; $waits++) {
            try {
                $response = $this->prepare(Http::withHeaders($headers))->get($url);
            } catch (\Exception $e) {
                return $this->toArray($e);
            }

            if (! $this->isRefused($response) || $waits === self::MAX_WAITS) {
                return $this->toArray($response);
            }

            $this->wait([$response]);
        }
    }

    /**
     * Several requests at the same time.
     *
     * @param  array<int|string, string>  $urls
     * @return array<int|string, array> The same keys, each with the result that get() gives
     */
    public function getMany(array $urls, array $headers = []): array
    {
        $responses = array_fill_keys(array_keys($urls), null);
        $open      = array_keys($urls);

        for ($waits = 0; $open; $waits++) {
            $answers = Http::pool(fn(Pool $pool) => array_map(
                fn(int | string $key) => $this->prepare($pool->as((string) $key))->withHeaders($headers)->get($urls[$key]),
                $open
            ));
            $responses = array_replace($responses, $answers);
            $refused   = array_filter($answers, $this->isRefused(...));

            if (! $refused || $waits === self::MAX_WAITS) {
                break;
            }

            $this->wait($refused);
            $open = array_keys($refused);
        }

        return array_map($this->toArray(...), $responses);
    }

    private function isRefused(Response | Throwable $response): bool
    {
        return $response instanceof Response && $response->status() === 429;
    }

    /** @param array<Response> $refused */
    private function wait(array $refused): void
    {
        $seconds = max(array_map(fn(Response $response) => (int) $response->header('Retry-After') ?: self::DEFAULT_WAIT, $refused));
        $seconds = min($seconds, 2 * self::DEFAULT_WAIT);

        // Inside a page request, waiting must not use up the time limit.
        if ((int) ini_get('max_execution_time') > 0) {
            set_time_limit($seconds + 120);
        }

        Sleep::for($seconds)->seconds();
    }

    private function prepare(PendingRequest $request): PendingRequest
    {
        return app()->environment('local')
            ? $request->withOptions(['verify' => config('services.http.local_ca_bundle')])
            : $request->timeout(180);
    }

    private function toArray(Response | Throwable $response): array
    {
        if ($response instanceof Throwable) {
            return ['status' => 500, 'message' => 'Something went wrong: ' . $response->getMessage()];
        }

        return $response->successful()
            ? ['status' => $response->status(), 'result' => $response->json()]
            : ['status' => $response->status(), 'message' => 'Failed to retrieve data.'];
    }
}
