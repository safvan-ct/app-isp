<?php
namespace App\Repository\Hadith;

use App\Enums\HadithCollectionType;
use App\Enums\HadithImportStatus;
use App\Enums\HadithImportType;
use App\Models\HadithCollection;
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

    public function findBusy(HadithImportType $type, HadithCollectionType $source): ?HadithImportLog
    {
        return HadithImportLog::where('type', $type)
            ->where('source', $source)
            ->where(fn($q) => $q
                ->where(fn($q) => $this->whereStatus($q, HadithImportStatus::RUNNING->value))
                // After a day the job is gone, for example because the queue was emptied.
                ->orWhere(fn($q) => $q->where('status', HadithImportStatus::QUEUED)->where('created_at', '>=', now()->subDay())))
            ->latest('id')
            ->first();
    }

    public function isWorkerMissing(): bool
    {
        return HadithImportLog::where('status', HadithImportStatus::QUEUED)->where('created_at', '<', now()->subMinute())->exists()
            && $this->whereStatus(HadithImportLog::query(), HadithImportStatus::RUNNING->value)->doesntExist();
    }

    public function finishedCollectionIds(HadithImportType $type): array
    {
        return HadithCollection::query()
            ->whereExists(fn($q) => $q->from('hadith_import_logs as logs')
                ->where('logs.type', $type->value)
                ->where('logs.status', HadithImportStatus::COMPLETED->value)
                ->whereNull('logs.hadith_book_id')
                ->where(fn($q) => $q
                    ->whereColumn('logs.hadith_collection_id', 'hadith_collections.id')
                    ->orWhere(fn($q) => $q
                        ->where('logs.title', 'All collections')
                        ->whereColumn('logs.source', 'hadith_collections.type')
                        ->whereColumn('logs.started_at', '>=', 'hadith_collections.created_at')))
                // Books that were added after the run did not get their chapters or hadiths.
                ->when($type !== HadithImportType::BOOKS, fn($q) => $q->whereNotExists(fn($q) => $q->from('hadith_books')
                    ->whereColumn('hadith_books.hadith_collection_id', 'hadith_collections.id')
                    ->whereColumn('hadith_books.created_at', '>', 'logs.started_at'))))
            ->pluck('id')
            ->all();
    }

    public function finishedBookIds(HadithImportType $type, int $collectionId): array
    {
        return HadithImportLog::where('type', $type)
            ->where('status', HadithImportStatus::COMPLETED)
            ->where('hadith_collection_id', $collectionId)
            ->whereNotNull('hadith_book_id')
            ->pluck('hadith_book_id')
            ->all();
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
