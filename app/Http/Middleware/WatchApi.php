<?php

namespace App\Http\Middleware;

use App\Enums\ApiRefusalReason;
use App\Repository\ApiSecurity\ApiSecurityInterface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses blocked addresses, and counts the refused calls for the CMS page "API Security".
 * Whoever refuses a call says why with note(). When the database fails here, the API still answers.
 */
class WatchApi
{
    private const REASON = 'api_refusal_reason';

    public function __construct(private ApiSecurityInterface $apiSecurityRepository) {}

    public static function note(Request $request, ApiRefusalReason $reason): void
    {
        $request->attributes->set(self::REASON, $reason);
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (rescue(fn() => $this->apiSecurityRepository->isBlocked($request->ip()), false)) {
            $this->record($request, ApiRefusalReason::BLOCKED);
            abort(403, 'This address is blocked.');
        }

        $response = $next($request);

        if ($reason = $request->attributes->get(self::REASON)) {
            $this->record($request, $reason);
        }

        return $response;
    }

    private function record(Request $request, ApiRefusalReason $reason): void
    {
        rescue(fn() => $this->apiSecurityRepository->record($request->ip(), $reason, $request->getRequestUri(), $request->userAgent()));
    }
}
