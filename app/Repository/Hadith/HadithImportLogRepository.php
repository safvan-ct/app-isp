<?php
namespace App\Repository\Hadith;

use App\Enums\HadithImportStatus;
use App\Enums\HadithImportType;
use App\Models\HadithImportLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class HadithImportLogRepository implements HadithImportLogInterface
{
    public function store(array $data): HadithImportLog
    {
        return HadithImportLog::create($data);
    }

    public function update(array $data, HadithImportLog $log): bool
    {
        return $log->update($data);
    }

    public function latestForBook(HadithImportType $type, int $bookId, ?int $chapterId): ?HadithImportLog
    {
        return HadithImportLog::where('type', $type)
            ->where('hadith_book_id', $bookId)
            ->where('hadith_chapter_id', $chapterId)
            ->latest('id')
            ->first();
    }

    public function paginateForCms(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return HadithImportLog::query()
            ->with('createdBy:id,first_name,last_name')
            ->when($filters['type'] ?? null, fn($q, $type) => $q->where('type', $type))
            ->when($filters['source'] ?? null, fn($q, $source) => $q->where('source', $source))
            ->when($filters['status'] ?? null, fn($q, $status) => $this->whereStatus($q, $status))
            ->when($filters['search'] ?? null, fn($q, $search) => $q->where('title', 'like', "%{$search}%"))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getStats(): array
    {
        return [
            'total'     => HadithImportLog::count(),
            'completed' => HadithImportLog::where('status', HadithImportStatus::COMPLETED)->count(),
            'attention' => HadithImportLog::whereIn('id', $this->latestIds())
                ->where(fn($q) => $q
                    ->whereIn('status', [HadithImportStatus::PARTIAL, HadithImportStatus::FAILED])
                    ->orWhere(fn($q) => $this->whereStatus($q, HadithImportStatus::STOPPED->value)))
                ->count(),
            'last'      => HadithImportLog::latest('id')->first(),
        ];
    }

    public function latestIds(): array
    {
        return HadithImportLog::selectRaw('MAX(id) as id')->groupBy('type', 'source', 'title')->pluck('id')->all();
    }

    /** "Stopped" is not stored: it is a running import without recent progress. */
    private function whereStatus(Builder $query, string $status): Builder
    {
        $limit = now()->subMinutes(HadithImportLog::STALE_AFTER_MINUTES);

        return match ($status) {
            HadithImportStatus::STOPPED->value => $query->where('status', HadithImportStatus::RUNNING)->where('updated_at', '<', $limit),
            HadithImportStatus::RUNNING->value => $query->where('status', HadithImportStatus::RUNNING)->where('updated_at', '>=', $limit),
            default                            => $query->where('status', $status),
        };
    }
}
