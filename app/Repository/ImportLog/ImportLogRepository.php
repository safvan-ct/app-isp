<?php
namespace App\Repository\ImportLog;

use App\Enums\ImportSource;
use App\Enums\ImportStatus;
use App\Enums\ImportType;
use App\Models\HadithCollection;
use App\Models\ImportLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ImportLogRepository implements ImportLogInterface
{
    public function store(array $data): ImportLog
    {
        return ImportLog::create($data);
    }

    public function find(int $id): ?ImportLog
    {
        return ImportLog::find($id);
    }

    public function update(array $data, ImportLog $log): bool
    {
        return $log->update($data);
    }

    public function destroy(ImportLog $log): bool
    {
        return (bool) $log->delete();
    }

    public function findBusy(ImportType $type, ImportSource $source): ?ImportLog
    {
        return $this->busy($source)->where('type', $type)->latest('id')->first();
    }

    public function isSourceBusy(ImportSource $source): bool
    {
        return $this->busy($source)->exists();
    }

    private function busy(ImportSource $source): Builder
    {
        return ImportLog::where('source', $source)
            ->where(fn($q) => $q
                ->where(fn($q) => $this->whereStatus($q, ImportStatus::RUNNING->value))
                // After a day the job is gone, for example because the queue was emptied.
                ->orWhere(fn($q) => $q->where('status', ImportStatus::QUEUED)->where('created_at', '>=', now()->subDay())));
    }

    public function isWorkerMissing(): bool
    {
        return ImportLog::where('status', ImportStatus::QUEUED)->where('created_at', '<', now()->subMinute())->exists()
            && $this->whereStatus(ImportLog::query(), ImportStatus::RUNNING->value)->doesntExist();
    }

    public function finishedCollectionIds(ImportType $type): array
    {
        return HadithCollection::query()
            ->whereExists(fn($q) => $q->from('import_logs as logs')
                ->where('logs.type', $type->value)
                ->where('logs.status', ImportStatus::COMPLETED->value)
                ->whereNull('logs.hadith_book_id')
                ->where(fn($q) => $q
                    ->whereColumn('logs.hadith_collection_id', 'hadith_collections.id')
                    ->orWhere(fn($q) => $q
                        ->where('logs.title', 'All collections')
                        ->whereColumn('logs.source', 'hadith_collections.type')
                        ->whereColumn('logs.started_at', '>=', 'hadith_collections.created_at')))
                // Books that were added after the run did not get their chapters or hadiths.
                ->when($type !== ImportType::BOOKS, fn($q) => $q->whereNotExists(fn($q) => $q->from('hadith_books')
                    ->whereColumn('hadith_books.hadith_collection_id', 'hadith_collections.id')
                    ->whereColumn('hadith_books.created_at', '>', 'logs.started_at'))))
            ->pluck('id')
            ->all();
    }

    public function finishedBookIds(ImportType $type, int $collectionId): array
    {
        return ImportLog::where('type', $type)
            ->where('status', ImportStatus::COMPLETED)
            ->where('hadith_collection_id', $collectionId)
            ->whereNotNull('hadith_book_id')
            ->pluck('hadith_book_id')
            ->all();
    }

    public function paginateForCms(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return ImportLog::query()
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
            'total'     => ImportLog::count(),
            'completed' => ImportLog::where('status', ImportStatus::COMPLETED)->count(),
            'attention' => ImportLog::whereIn('id', $this->latestIds())
                ->where(fn($q) => $q
                    ->whereIn('status', [ImportStatus::PARTIAL, ImportStatus::FAILED])
                    ->orWhere(fn($q) => $this->whereStatus($q, ImportStatus::STOPPED->value)))
                ->count(),
            'last'      => ImportLog::latest('id')->first(),
        ];
    }

    public function latestIds(): array
    {
        return ImportLog::selectRaw('MAX(id) as id')->groupBy('type', 'source', 'title')->pluck('id')->all();
    }

    /** "Stopped" is not stored: it is a running import without recent progress. */
    private function whereStatus(Builder $query, string $status): Builder
    {
        $limit = now()->subMinutes(ImportLog::STALE_AFTER_MINUTES);

        return match ($status) {
            ImportStatus::STOPPED->value => $query->where('status', ImportStatus::RUNNING)->where('updated_at', '<', $limit),
            ImportStatus::RUNNING->value => $query->where('status', ImportStatus::RUNNING)->where('updated_at', '>=', $limit),
            default                            => $query->where('status', $status),
        };
    }
}
