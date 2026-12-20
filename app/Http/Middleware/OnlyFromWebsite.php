<?php

namespace App\Http\Middleware;

use App\Enums\ApiRefusalReason;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses API calls that do not come from a website in WEBSITE_URLS.
 * A browser always sends the right address. A script can imitate it, so the limits still matter.
 */
class OnlyFromWebsite
{
    public function handle(Request $request, Closure $next): Response
    {
        $websites = config('cors.allowed_origins');

        if (! in_array('*', $websites, true) && ! in_array($this->origin($request), $websites, true)) {
            WatchApi::note($request, ApiRefusalReason::WEBSITE);
            abort(403, 'This API is only for its website.');
        }

        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }

    /** Scheme, host and port, such as "https://example.com". */
    private function origin(Request $request): ?string
    {
        $url = parse_url((string) ($request->headers->get('Origin') ?: $request->headers->get('Referer')));

        if (empty($url['scheme']) || empty($url['host'])) {
            return null;
        }

        return strtolower("{$url['scheme']}://{$url['host']}" . (isset($url['port']) ? ":{$url['port']}" : ''));
    }
}
