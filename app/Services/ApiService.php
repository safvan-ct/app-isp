<?php
namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class ApiService
{
    public function get($url, array $headers = [])
    {
        try {
            return $this->toArray($this->prepare(Http::withHeaders($headers))->get($url));
        } catch (\Exception $e) {
            return $this->toArray($e);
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
        $responses = Http::pool(fn(Pool $pool) => array_map(
            fn(int | string $key) => $this->prepare($pool->as((string) $key))->withHeaders($headers)->get($urls[$key]),
            array_keys($urls)
        ));

        return array_map($this->toArray(...), $responses);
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
