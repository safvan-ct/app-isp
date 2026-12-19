<?php
namespace App\Services;

use App\Enums\HadithCollectionType;
use App\Enums\HadithImportType;
use App\Models\HadithBook;
use App\Models\HadithChapter;
use App\Models\HadithChapterTranslation;
use App\Models\HadithCollection;
use App\Models\HadithImportLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Imports the chapters of one book, of one collection, or of every collection of a source.
 *
 * Every book is asked for, but only books that have chapters are changed. Each book is saved by
 * itself, so one failure does not undo the others. Importing again refreshes numbers, names and
 * descriptions. It never touches slug, sort or the active switch.
 */
class HadithChapterImportService
{
    /** Books that are requested at the same time. */
    private const GROUP = 5;

    /** After this many failed books in a row the source is down or refuses us: stop asking. */
    private const MAX_FAILURES = 5;

    public function __construct(
        protected HadithCollectionImportService $collectionImportService,
        protected HadithImportLogService $importLogService,
    ) {}

    /**
     * @return array{status:bool, message:string, warnings:string[], new_count:int, updated_count:int, log_id:int}
     */
    public function importChapters(HadithCollectionType $type, ?int $collectionId, ?int $bookId, int $userId): array
    {
        // All books of sunnah.com take minutes: finish also when the browser gives up waiting.
        set_time_limit(0);
        ignore_user_abort(true);

        $book         = $bookId ? HadithBook::with('collection')->findOrFail($bookId) : null;
        $collectionId = $book?->hadith_collection_id ?? $collectionId;

        $collections = HadithCollection::where('type', $type)
            ->when($collectionId, fn($q) => $q->where('id', $collectionId))
            ->whereHas('books')
            ->with(['books' => fn($q) => $q->when($bookId, fn($q) => $q->where('id', $bookId))->orderBy('priority')->orderBy('id')])
            ->orderBy('priority')
            ->orderBy('id')
            ->get();

        $title = match (true) {
            (bool) $book         => $book->displayName(),
            (bool) $collectionId => $collections->first()?->name ?? 'Collection without books',
            default              => 'All collections',
        };

        return $this->importLogService->run(
            HadithImportType::CHAPTERS,
            $type,
            Str::limit($title, 180),
            fn(HadithImportLog $log) => $this->import($type, $collections, (bool) $book, $userId, $log),
            [
                'hadith_collection_id' => $collectionId,
                'hadith_book_id'       => $bookId,
                'total_parts'          => $collections->sum(fn(HadithCollection $collection) => $collection->books->count()),
            ]
        );
    }

    /** @param Collection<int, HadithCollection> $collections With the books to import */
    private function import(HadithCollectionType $type, Collection $collections, bool $oneBook, int $userId, HadithImportLog $log): array
    {
        $source   = $this->collectionImportService->source($type);
        $results  = [];
        $warnings = [];
        $failed   = 0;
        $inARow   = 0;

        foreach ($collections as $collection) {
            $counts       = ['new' => 0, 'updated' => 0];
            $failedBefore = $failed;

            foreach ($collection->books->chunk(self::GROUP) as $books) {
                try {
                    $answers = $source->chapters($collection, $books);
                } catch (Throwable $e) {
                    $answers = $books->mapWithKeys(fn(HadithBook $book) => [$book->id => $e])->all();
                }

                foreach ($books as $book) {
                    $part = "{$collection->slug} {$book->number}";

                    try {
                        $rows = $answers[$book->id] ?? [];

                        if ($rows instanceof Throwable) {
                            throw $rows;
                        }

                        if ($rows) {
                            $saved = DB::transaction(fn() => $this->save($book, $rows, $userId));
                            $counts['new'] += $saved['new'];
                            $counts['updated'] += $saved['updated'];
                        }

                        $inARow = 0;
                        $this->importLogService->partDone($log, $part);
                    } catch (Throwable $e) {
                        $failed++;
                        $inARow++;
                        $warnings[] = "Book \"{$part}\": " . $this->importLogService->explain($e);
                        $this->importLogService->partFailed($log, $part);
                    }
                }

                if ($inARow >= self::MAX_FAILURES) {
                    $warnings[] = "Stopped after {$inARow} failed books in a row. The books after them were not requested.";
                    break;
                }
            }

            if (array_sum($counts)) {
                $results[] = ['name' => $collection->name] + $counts;
            } elseif ($failed === $failedBefore) {
                $warnings[] = $oneBook
                    ? 'The source has no chapters for this book.'
                    : "Collection \"{$collection->name}\": The source has no chapters.";
            }

            if ($inARow >= self::MAX_FAILURES) {
                break;
            }
        }

        $new     = array_sum(array_column($results, 'new'));
        $updated = array_sum(array_column($results, 'updated'));

        return [
            'status'        => $failed === 0,
            'message'       => match (true) {
                $failed > 0 => "{$failed} book(s) failed. New: {$new}, Updated: {$updated}",
                ! $results  => 'The source has no chapters here. Nothing was saved.',
                default     => "Chapters import completed. New: {$new}, Updated: {$updated}",
            },
            'warnings'      => $warnings,
            'results'       => $results,
            'new_count'     => $new,
            'updated_count' => $updated,
        ];
    }

    /** @return array{new:int, updated:int} */
    private function save(HadithBook $book, array $rows, int $userId): array
    {
        $counts = ['new' => 0, 'updated' => 0];

        foreach ($rows as $index => $row) {
            $texts   = array_filter($row['texts'], fn(array $text) => filled($text['name']));
            $chapter = HadithChapter::firstOrNew(['hadith_book_id' => $book->id, 'source_key' => $row['key']]);
            $counts[$chapter->exists ? 'updated' : 'new']++;

            if (! $chapter->exists) {
                $chapter->slug = $this->slug($row['key']);
                $chapter->sort = $index + 1;
            }

            $chapter->fill([
                'chapter_number' => $row['number'],
                'name'           => $texts['en']['name'] ?? reset($texts)['name'] ?? "Chapter {$row['number']}",
            ])->save();

            foreach ($texts as $lang => $text) {
                HadithChapterTranslation::updateOrCreate(
                    ['hadith_chapter_id' => $chapter->id, 'lang' => $lang],
                    array_filter($text) + ['created_by' => $userId]
                );
            }
        }

        $book->update(['chapter_count' => $book->chapters()->count()]);

        return $counts;
    }

    /** Chapter "1.00" becomes 1, and "1.10" becomes 1-10. Both can have the number 1, so the number cannot be used. */
    private function slug(string $key): string
    {
        return Str::slug(str_replace('.', '-', preg_replace('/\.0+$/', '', $key)));
    }
}
