<?php
namespace App\Services;

use App\Enums\HadithCollectionType;
use App\Enums\HadithImportType;
use App\Models\HadithBook;
use App\Models\HadithChapter;
use App\Models\HadithCollection;
use App\Models\HadithVerse;
use App\Models\HadithVerseTranslation;
use App\Services\HadithCollection\CollectionSource;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Imports hadiths. A hadith is recognised by its id at the source, because numbers repeat or are missing.
 *
 * Importing again refreshes numbers, texts and gradings. It never touches the active switch.
 */
class HadithVerseImportService extends HadithPerBookImportService
{
    /** Hadiths per query: a collection has thousands, and some texts are very long. */
    private const ROWS = 100;

    /** @return array{status:bool, message:string, warnings:string[], new_count:int, updated_count:int, log_id:int} */
    public function importVerses(HadithCollectionType $type, ?int $collectionId, ?int $bookId, int $userId): array
    {
        return $this->run($type, $collectionId, $bookId, $userId);
    }

    protected function type(): HadithImportType
    {
        return HadithImportType::VERSES;
    }

    protected function load(CollectionSource $source, HadithCollection $collection, Collection $books): array
    {
        return $source->hadiths($collection, $books);
    }

    protected function save(HadithBook $book, array $rows, int $userId): array
    {
        $hadiths   = collect($rows)->unique('key')->values();
        $existing  = $book->verses()->whereNotNull('source_key')->pluck('id', 'source_key');
        $chapters  = $book->chapters()->whereNotNull('source_key')->pluck('id', 'source_key');
        $chapterId = fn(array $row) => $row['chapter_key'] === null ? null : $chapters->get($row['chapter_key']);

        $this->upsert(HadithVerse::class, ['hadith_book_id', 'source_key'], $hadiths->map(fn(array $row, int $index) => [
            'hadith_book_id'    => $book->id,
            'hadith_chapter_id' => $chapterId($row),
            'source_key'        => $row['key'],
            'chapter_number'    => $row['chapter_number'],
            'hadith_number'     => $row['number'],
            'heading'           => $row['heading'],
            'text'              => $row['text'],
            'volume'            => $row['volume'],
            'status'            => $row['status'],
            'graded_by'         => $row['graded_by'],
            'sort'              => $index + 1,
        ]));

        $ids = $book->verses()->whereNotNull('source_key')->pluck('id', 'source_key');

        $this->upsert(HadithVerseTranslation::class, ['hadith_verse_id', 'lang'], $hadiths->flatMap(
            fn(array $row) => collect($row['translations'])
                ->filter(fn(array $text) => filled($text['text']))
                ->map(fn(array $text, string $lang) => $text + [
                    'hadith_verse_id' => $ids->get($row['key']),
                    'lang'            => $lang,
                    'created_by'      => $userId,
                ])
                ->values()
        ));

        HadithChapter::where('hadith_book_id', $book->id)->update([
            'hadith_count' => DB::raw('(select count(*) from hadith_verses where hadith_verses.hadith_chapter_id = hadith_chapters.id)'),
        ]);

        // hadithapi.com does not say how many hadiths a book has.
        if ($book->hadith_count === null) {
            $book->update(['hadith_count' => $ids->count()]);
        }

        $updated  = $hadiths->filter(fn(array $row) => $existing->has($row['key']))->count();
        $skipped  = count($rows) - $hadiths->count();
        $unlinked = $hadiths->contains(fn(array $row) => $row['chapter_key'] !== null && ! $chapterId($row));

        return [
            'new'      => $hadiths->count() - $updated,
            'updated'  => $updated,
            'skipped'  => $skipped,
            'warnings' => array_keys(array_filter([
                'some hadiths have a chapter that is not here yet. Import the chapters, then the hadiths again.' => $unlinked,
                'the source sent some hadiths twice. Only the first one was saved.'                              => $skipped > 0,
            ])),
        ];
    }

    /**
     * Insert or refresh many rows. A column that this source never fills keeps what staff entered.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     */
    private function upsert(string $model, array $uniqueBy, Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }

        $refresh = array_filter(
            array_diff(array_keys($rows->first()), $uniqueBy, ['created_by']),
            fn(string $column) => $column === 'hadith_chapter_id' || $rows->contains(fn(array $row) => $row[$column] !== null)
        );

        foreach ($rows->chunk(self::ROWS) as $chunk) {
            $model::upsert($chunk->values()->all(), $uniqueBy, array_values($refresh));
        }
    }
}
