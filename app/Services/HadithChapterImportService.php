<?php
namespace App\Services;

use App\Enums\HadithCollectionType;
use App\Enums\HadithImportType;
use App\Models\HadithBook;
use App\Models\HadithChapter;
use App\Models\HadithChapterTranslation;
use App\Models\HadithCollection;
use App\Services\HadithCollection\CollectionSource;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Imports chapters. Every book is asked for, but only books that have chapters are changed.
 *
 * Importing again refreshes numbers, names and descriptions. It never touches slug, sort or the active switch.
 */
class HadithChapterImportService extends HadithPerBookImportService
{
    /** @return array{status:bool, message:string, warnings:string[], new_count:int, updated_count:int, log_id:int} */
    public function importChapters(HadithCollectionType $type, ?int $collectionId, ?int $bookId, int $userId): array
    {
        return $this->run($type, $collectionId, $bookId, $userId);
    }

    protected function type(): HadithImportType
    {
        return HadithImportType::CHAPTERS;
    }

    protected function load(CollectionSource $source, HadithCollection $collection, Collection $books): array
    {
        return $source->chapters($collection, $books);
    }

    protected function save(HadithBook $book, array $rows, int $userId): array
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
