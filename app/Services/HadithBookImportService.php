<?php
namespace App\Services;

use App\Enums\HadithCollectionType;
use App\Enums\ImportSource;
use App\Enums\ImportType;
use App\Models\HadithBook;
use App\Models\HadithBookTranslation;
use App\Models\HadithCollection;
use App\Models\ImportLog;
use App\Repository\Hadith\HadithCollectionInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Imports the books of one collection, or of every collection of a source.
 *
 * Each collection is saved by itself, so one failure does not undo the others. Importing again
 * refreshes names, hadith numbers and counts. It never touches priority, the active switch, or
 * languages the source does not have.
 */
class HadithBookImportService
{
    public function __construct(
        protected HadithCollectionImportService $collectionImportService,
        protected ImportLogService $importLogService,
        protected HadithCollectionInterface $hadithCollectionRepository,
    ) {}

    /**
     * @param  bool  $isCheck  Keep no log when nothing was found and nothing went wrong
     * @return array{status:bool, message:string, warnings:string[], new_count:int, updated_count:int, log_id:?int}
     */
    public function importBooks(HadithCollectionType $type, ?int $collectionId, int $userId, bool $isCheck = false): array
    {
        set_time_limit(0);

        $collections = HadithCollection::where('type', $type)
            ->when($collectionId, fn($q) => $q->where('id', $collectionId))
            ->orderBy('priority')
            ->orderBy('id')
            ->get();

        $result = $this->importLogService->run(
            ImportType::BOOKS,
            ImportSource::ofCollections($type),
            $collectionId ? $collections->sole()->name : 'All collections',
            fn(ImportLog $log) => $this->import($type, $collections, $userId, $log),
            ['hadith_collection_id' => $collectionId, 'total_parts' => $collections->count()]
        );

        if ($isCheck && $result['status'] && ! $result['new_count'] && ! $result['updated_count']) {
            $this->importLogService->discard($result['log_id']);
            $result['log_id'] = null;
        }

        return $result;
    }

    /** @param Collection<int, HadithCollection> $collections */
    private function import(HadithCollectionType $type, Collection $collections, int $userId, ImportLog $log): array
    {
        $source   = $this->collectionImportService->source($type);
        $results  = [];
        $warnings = [];
        $failed   = 0;

        foreach ($collections as $collection) {
            try {
                $rows = $source->books($collection);

                if ($rows) {
                    $results[] = ['name' => $collection->name] + DB::transaction(fn() => $this->save($collection, $rows, $userId));
                    $this->hadithCollectionRepository->refreshStats($collection->id);
                } else {
                    $warnings[] = "Collection \"{$collection->name}\": The source has no books.";
                }

                $this->importLogService->partDone($log, $collection->name);
            } catch (Throwable $e) {
                $failed++;
                $warnings[] = "Collection \"{$collection->name}\": " . $this->importLogService->explain($e);
                $this->importLogService->partFailed($log, $collection->name);
            }
        }

        $new     = array_sum(array_column($results, 'new'));
        $updated = array_sum(array_column($results, 'updated'));

        return [
            'status'        => $failed === 0,
            'message'       => ($failed ? "{$failed} of {$collections->count()} collection(s) failed." : 'Books import completed.')
                . " New: {$new}, Updated: {$updated}",
            'warnings'      => $warnings,
            'results'       => $results,
            'new_count'     => $new,
            'updated_count' => $updated,
        ];
    }

    /** @return array{new:int, updated:int} */
    private function save(HadithCollection $collection, array $rows, int $userId): array
    {
        $counts = ['new' => 0, 'updated' => 0];
        usort($rows, fn(array $a, array $b) => $this->order($a['number']) <=> $this->order($b['number']));

        foreach ($rows as $index => $row) {
            $names = array_filter(array_map(trim(...), array_filter($row['names'])));
            unset($row['names']);

            $book = HadithBook::firstOrNew(['hadith_collection_id' => $collection->id, 'number' => $row['number']]);
            $counts[$book->exists ? 'updated' : 'new']++;

            if (! $book->exists) {
                $book->slug     = $this->slug($collection, $row['number']);
                $book->priority = $index + 1;
            }

            // null = this source does not know it.
            $book->fill(array_filter($row, fn($value) => $value !== null) + [
                'name' => $names['en'] ?? reset($names) ?: "Book {$row['number']}",
            ])->save();

            foreach ($names as $lang => $name) {
                HadithBookTranslation::updateOrCreate(
                    ['hadith_book_id' => $book->id, 'lang' => $lang],
                    ['name' => $name, 'created_by' => $userId]
                );
            }
        }

        return $counts;
    }

    /** Unique everywhere, because API links use only the slug: sunnah-bukhari-1. */
    private function slug(HadithCollection $collection, string $number): string
    {
        return Str::slug("{$collection->type->value}-{$collection->slug}-" . $this->readable($number));
    }

    /** sunnah.com writes book 8b of Shama'il as "-8", which would become the slug of book 8. */
    private function readable(string $number): string
    {
        return preg_replace('/^-(\d+)$/', '$1b', $number);
    }

    /** introduction, 1, 2, ... 35, 35b, 36 */
    private function order(string $number): float
    {
        $number = $this->readable($number);

        return (float) $number + (is_numeric($number) || ! (float) $number ? 0 : 0.5);
    }
}
