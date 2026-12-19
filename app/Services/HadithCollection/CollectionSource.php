<?php
namespace App\Services\HadithCollection;

use App\Models\HadithCollection;
use RuntimeException;

/** One place hadith collections, and the books inside them, can be imported from. */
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
}
