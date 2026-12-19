<?php
namespace App\Services\HadithCollection;

use RuntimeException;

/** One place hadith collections can be imported from. */
interface CollectionSource
{
    /**
     * Every collection of this source, in one common format:
     *
     *   slug, name, writer, has_books, has_chapters, total_hadith, available_hadith,
     *   translations: [lang => [name, description (optional)]]
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws RuntimeException With a message that is safe to show to staff (no URL, no API key).
     */
    public function collections(): array;
}
