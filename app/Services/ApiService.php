<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;

class ApiService
{
    public function get($url)
    {
        try {
            $response = app()->environment('local')
                ? Http::withOptions(['verify' => config('services.http.local_ca_bundle')])->get($url)
                : Http::timeout(180)->get($url);

            if ($response->successful()) {
                return ['status' => $response->status(), 'result' => $response->json()];
            }

            return ['status' => $response->status(), 'message' => 'Failed to retrieve data.'];
        } catch (\Exception $e) {
            return ['status' => 500, 'message' => 'Something went wrong: ' . $e->getMessage()];
        }
    }
}
