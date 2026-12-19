<?php
namespace App\Services;

use App\Enums\HadithCollectionType;
use App\Enums\ImportSource;
use App\Enums\ImportType;
use App\Models\HadithBook;
use App\Models\HadithCollection;
use App\Models\ImportLog;
use App\Repository\Hadith\HadithCollectionInterface;
use App\Services\HadithCollection\CollectionSource;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Imports what is inside books (chapters or hadiths) for one book, one collection, or every collection of a source.
 *
 * It runs in the background (App\Jobs\RunImport). Each book is saved by itself, so one failure does not undo the others.
 */
abstract class HadithPerBookImportService
{
    /** Books that are requested at the same time. */
    private const GROUP = 5;

    /** After this many failed books in a row the source is down or refuses us: stop asking. */
    private const MAX_FAILURES = 5;

    public function __construct(
        protected HadithCollectionImportService $collectionImportService,
        protected ImportLogService $importLogService,
        protected HadithCollectionInterface $hadithCollectionRepository,
    ) {}

    abstract protected function type(): ImportType;

    /**
     * @param  Collection<int, HadithBook>  $books
     * @return array<int, array<int, array<string, mixed>>|Throwable> By book id
     */
    abstract protected function load(CollectionSource $source, HadithCollection $collection, Collection $books): array;

    /** @return array{new:int, updated:int, skipped?:int, warnings?:string[]} */
    abstract protected function save(HadithBook $book, array $rows, int $userId): array;

    /** Whether this import tells what stays empty, so that it can be hidden. */
    protected function hidesEmpty(): bool
    {
        return false;
    }

    /** Hand the import to the queue worker. The log shows its progress and result. */
    public function queue(HadithCollectionType $type, ?int $collectionId, ?int $bookId, int $userId): ImportLog
    {
        $book         = $bookId ? HadithBook::with('collection')->findOrFail($bookId) : null;
        $collectionId = $book?->hadith_collection_id ?? $collectionId;
        $collections  = $this->collections($type, $collectionId, $bookId);

        $title = match (true) {
            (bool) $book         => $book->displayName(),
            (bool) $collectionId => $collections->first()?->name ?? 'Collection without books',
            default              => 'All collections',
        };

        return $this->importLogService->queue($this->type(), ImportSource::ofCollections($type), Str::limit($title, 180), $userId, [
            'hadith_collection_id' => $collectionId,
            'hadith_book_id'       => $bookId,
            'total_parts'          => $collections->sum(fn(HadithCollection $collection) => $collection->books->count()),
        ]);
    }

    /**
     * One step of the import itself, called by the job. Books that the log has already are skipped.
     *
     * @return ?array{status:bool, message:string, log_id:int} Null when there are books left for a next step
     */
    public function perform(ImportLog $log): ?array
    {
        $type        = $log->source->collectionType();
        $collections = $this->collections($type, $log->hadith_collection_id, $log->hadith_book_id);

        return $this->importLogService->perform($log, fn() => $this->import($type, $collections, $log));
    }

    /** @return Collection<int, HadithCollection> With the books to import */
    private function collections(HadithCollectionType $type, ?int $collectionId, ?int $bookId): Collection
    {
        return HadithCollection::where('type', $type)
            ->when($collectionId, fn($q) => $q->where('id', $collectionId))
            ->whereHas('books')
            ->with(['books' => fn($q) => $q->when($bookId, fn($q) => $q->where('id', $bookId))->orderBy('priority')->orderBy('id')])
            ->orderBy('priority')
            ->orderBy('id')
            ->get();
    }

    /** @param Collection<int, HadithCollection> $collections With the books to import */
    private function import(HadithCollectionType $type, Collection $collections, ImportLog $log): ?array
    {
        $what     = $this->type() === ImportType::CHAPTERS ? 'chapters' : 'hadiths';
        $source   = $this->collectionImportService->source($type);
        $deadline = $this->importLogService->stepDeadline();
        $handled  = [...$log->done_parts ?? [], ...$log->failed_parts ?? []];
        $worked   = false;
        $inARow   = 0;

        foreach ($collections as $collection) {
            $open = $collection->books->reject(fn(HadithBook $book) => in_array($this->part($collection, $book), $handled, true));

            foreach ($open->chunk(self::GROUP) as $books) {
                // At least one group per step, or the import would never end.
                if ($worked && now()->gte($deadline)) {
                    return null;
                }

                $worked = true;
                $result = $this->importGroup($source, $collection, $books, $log);
                $inARow = $result['done'] ? $result['failed_at_end'] : $inARow + count($result['failed']);
                $stop   = $inARow >= self::MAX_FAILURES;
                $isLast = $books->last()->is($open->last());

                $this->updateCollection($collection, $books, $result, $isLast, $log);

                if ($isLast || $stop) {
                    array_push($result['warnings'], ...$this->collectionNotes($collection, $result, $what, $log));
                }
                if ($stop) {
                    $result['warnings'][] = "Stopped after {$inARow} failed books in a row. The books after them were not requested.";
                }

                $this->importLogService->addProgress($log, $result, $result['done'], $result['failed']);

                if ($stop) {
                    break 2;
                }
            }
        }

        $failed = count($log->failed_parts ?? []);

        return [
            'status'  => $failed === 0,
            'message' => match (true) {
                $failed > 0     => "{$failed} book(s) failed. New: {$log->new_count}, Updated: {$log->updated_count}",
                ! $log->results => "The source has no {$what} here. Nothing was saved.",
                default         => ucfirst($what) . " import completed. New: {$log->new_count}, Updated: {$log->updated_count}",
            },
        ];
    }

    /**
     * Request some books at the same time and save them one by one.
     *
     * @param  Collection<int, HadithBook>  $books
     * @return array{new_count:int, updated_count:int, skipped_count:int, results:array, warnings:string[], done:string[], failed:string[], asked:int[], failed_at_end:int}
     */
    private function importGroup(CollectionSource $source, HadithCollection $collection, Collection $books, ImportLog $log): array
    {
        $result = [
            'new_count' => 0, 'updated_count' => 0, 'skipped_count' => 0, 'results' => [], 'warnings' => [],
            'done'      => [], 'failed'       => [], 'asked'        => [], 'failed_at_end' => 0,
        ];

        try {
            $answers = $this->load($source, $collection, $books);
        } catch (Throwable $e) {
            $answers = $books->mapWithKeys(fn(HadithBook $book) => [$book->id => $e])->all();
        }

        foreach ($books as $book) {
            $part = $this->part($collection, $book);

            try {
                $rows = $answers[$book->id] ?? [];

                if ($rows instanceof Throwable) {
                    throw $rows;
                }

                if ($rows) {
                    $saved = DB::transaction(fn() => $this->save($book, $rows, (int) $log->created_by));
                    $result['new_count'] += $saved['new'];
                    $result['updated_count'] += $saved['updated'];
                    $result['skipped_count'] += $saved['skipped'] ?? 0;

                    foreach ($saved['warnings'] ?? [] as $warning) {
                        $result['warnings'][] = "Book \"{$part}\": {$warning}";
                    }
                }

                $result['done'][]        = $part;
                $result['asked'][]       = $book->id;
                $result['failed_at_end'] = 0;
            } catch (Throwable $e) {
                $result['failed'][]   = $part;
                $result['warnings'][] = "Book \"{$part}\": " . $this->importLogService->explain($e);
                $result['failed_at_end']++;
            }
        }

        if ($result['new_count'] + $result['updated_count']) {
            $result['results'][] = ['name' => $collection->name, 'new' => $result['new_count'], 'updated' => $result['updated_count']];
        }

        return $result;
    }

    /** Stats, and what is hidden because it is empty. After every group, so it is also right when the import is cut off. */
    private function updateCollection(HadithCollection $collection, Collection $books, array $result, bool $isLast, ImportLog $log): void
    {
        $this->hadithCollectionRepository->refreshStats($collection->id, $books->modelKeys());

        if ($this->hidesEmpty()) {
            $isComplete = $isLast && ! $log->hadith_book_id && ! $this->hasFailures($collection, $result, $log);
            $this->hadithCollectionRepository->hideEmpty($collection->id, $result['asked'], $isComplete);
        }
    }

    /** @return string[] What to say when the last book of a collection is done */
    private function collectionNotes(HadithCollection $collection, array $result, string $what, ImportLog $log): array
    {
        $notes = [];

        if ($this->hidesEmpty()) {
            foreach (array_filter($this->hadithCollectionRepository->countHiddenSince($collection->id, $log->started_at)) as $level => $count) {
                $notes[] = "Collection \"{$collection->name}\": " . match ($level) {
                    'collection' => 'The collection has no hadiths, so it is hidden now.',
                    default      => "{$count} " . Str::plural($level, $count) . ' without hadiths hidden.',
                };
            }
        }

        $hasResults = $result['results'] || in_array($collection->name, array_column($log->results ?? [], 'name'), true);

        if (! $hasResults && ! $this->hasFailures($collection, $result, $log)) {
            $notes[] = $log->hadith_book_id
                ? "The source has no {$what} for this book."
                : "Collection \"{$collection->name}\": The source has no {$what}.";
        }

        return $notes;
    }

    /** In this group, or in an earlier one. */
    private function hasFailures(HadithCollection $collection, array $result, ImportLog $log): bool
    {
        return $result['failed']
            || collect($log->failed_parts)->contains(fn(string $part) => str_starts_with($part, "{$collection->slug} "));
    }

    /** How the log names a book: "bukhari 65". */
    private function part(HadithCollection $collection, HadithBook $book): string
    {
        return "{$collection->slug} {$book->number}";
    }
}
