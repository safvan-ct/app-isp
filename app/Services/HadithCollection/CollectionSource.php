<?php
namespace App\Services\HadithCollection;

use App\Models\HadithBook;
use App\Models\HadithCollection;
use Illuminate\Support\Collection;
use RuntimeException;
use Throwable;

/** One place hadith collections, with their books, chapters and hadiths, can be imported from. */
interface CollectionSource
{
    /**
     * Every collection of this source, in one common format:
     *
     *   slug, name, writer, has_books, has_chapters, total_hadith, available_hadith,
     *   translations: [lang => [name, writer (optional), description (optional)]]
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws RuntimeException With a message that is safe to show to staff (no URL, no API key).
     */
    public function collections(): array;

    /**
     * Every book of one collection, such as "Revelation" in Sahih al-Bukhari. Empty when there are none.
     *
     *   number (text: "1", "35b", "introduction"), hadith_start, hadith_end, hadith_count,
     *   names: [lang => name]
     *
     * null means that this source does not know the value.
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws RuntimeException With a message that is safe to show to staff (no URL, no API key).
     */
    public function books(HadithCollection $collection): array;

    /**
     * The chapters of some books of one collection, by book id, in the order of the source:
     *
     *   key (unique in the book: "1.10"), number (text, can repeat: "1", "5B"),
     *   texts: [lang => [name, description]]
     *
     * A book without chapters has an empty list or is left out. A book that could not be loaded has the error.
     *
     * @param  Collection<int, HadithBook>  $books
     * @return array<int, array<int, array<string, mixed>>|Throwable>
     *
     * @throws RuntimeException When no book can be loaded, with a message that is safe to show to staff.
     */
    public function chapters(HadithCollection $collection, Collection $books): array;

    /**
     * The hadiths of some books of one collection, by book id, in the order of the source:
     *
     *   key (unique in the book), chapter_key (key of its chapter, null = not in a chapter), chapter_number,
     *   number (text, can repeat or be null: "1", "8 a"), heading, text (both Arabic), volume, status (grading),
     *   graded_by, translations: [lang => [narrator, heading, text]]
     *
     * Books without hadiths and books that could not be loaded work as in chapters().
     *
     * @param  Collection<int, HadithBook>  $books
     * @return array<int, array<int, array<string, mixed>>|Throwable>
     *
     * @throws RuntimeException When no book can be loaded, with a message that is safe to show to staff.
     */
    public function hadiths(HadithCollection $collection, Collection $books): array;
}
