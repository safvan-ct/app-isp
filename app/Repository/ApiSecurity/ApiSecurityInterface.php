<?php
namespace App\Repository\ApiSecurity;

use App\Enums\ApiRefusalReason;
use App\Models\ApiBlockedIp;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ApiSecurityInterface
{
    public function isBlocked(string $ip): bool;

    /** Count one refused call. */
    public function record(string $ip, ApiRefusalReason $reason, string $url, ?string $userAgent): void;

    /** Remove refusals that are older than ApiRefusal::KEEP_DAYS. */
    public function prune(): void;

    /** @param  array{period?: string, reason?: string, ip?: string}  $filters  period: number of days, today included */
    public function paginateForCms(array $filters, int $perPage = 20): LengthAwarePaginator;

    /** @return array{today: int, suspicious: int, blocked: int} */
    public function getStats(): array;

    public function getBlocked(): Collection;
    public function store(array $data): ApiBlockedIp;
    public function destroy(ApiBlockedIp $blockedIp): bool;
}
