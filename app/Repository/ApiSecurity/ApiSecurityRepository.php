<?php
namespace App\Repository\ApiSecurity;

use App\Enums\ApiRefusalReason;
use App\Models\ApiBlockedIp;
use App\Models\ApiRefusal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Lottery;

class ApiSecurityRepository implements ApiSecurityInterface
{
    public function isBlocked(string $ip): bool
    {
        return ApiBlockedIp::where('ip', $ip)->exists();
    }

    public function record(string $ip, ApiRefusalReason $reason, string $url, ?string $userAgent): void
    {
        // Both texts come from the visitor: they can be too long or broken.
        $clean = fn(?string $text) => $text === null ? null : mb_substr(mb_scrub($text), 0, 191);
        $last  = ['last_url' => $clean($url), 'user_agent' => $clean($userAgent), 'last_at' => now()->toDateTimeString()];

        ApiRefusal::upsert(
            [['date' => today()->toDateString(), 'ip' => $ip, 'reason' => $reason->value, 'hits' => 1, 'first_at' => $last['last_at'], ...$last]],
            ['date', 'ip', 'reason'],
            ['hits' => DB::raw('hits + 1'), ...$last]
        );

        Lottery::odds(1, 100)->winner(fn() => $this->prune())->choose();
    }

    public function prune(): void
    {
        ApiRefusal::whereDate('date', '<', today()->subDays(ApiRefusal::KEEP_DAYS))->delete();
    }

    public function paginateForCms(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return ApiRefusal::query()
            ->whereDate('date', '>=', $this->firstDay((int) ($filters['period'] ?? 7)))
            ->when($filters['reason'] ?? null, fn($q, $reason) => $q->where('reason', $reason))
            ->when($filters['ip'] ?? null, fn($q, $ip) => $q->where('ip', 'like', "{$ip}%"))
            ->orderByDesc('hits')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getStats(): array
    {
        return [
            'today'      => (int) ApiRefusal::whereDate('date', $this->firstDay(1))->sum('hits'),
            'suspicious' => ApiRefusal::whereDate('date', '>=', $this->firstDay(7))
                ->whereIn('reason', [ApiRefusalReason::DAY, ApiRefusalReason::TEXTS])
                ->distinct()
                ->count('ip'),
            'blocked'    => ApiBlockedIp::count(),
        ];
    }

    public function getBlocked(): Collection
    {
        return ApiBlockedIp::with('createdBy:id,first_name,last_name')->latest('id')->get();
    }

    public function store(array $data): ApiBlockedIp
    {
        return ApiBlockedIp::create($data);
    }

    public function destroy(ApiBlockedIp $blockedIp): bool
    {
        return (bool) $blockedIp->delete();
    }

    private function firstDay(int $days): string
    {
        return today()->subDays(max($days, 1) - 1)->toDateString();
    }
}
