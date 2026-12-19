<?php
namespace App\Repository\Hadith;

use App\Models\HadithCollection;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Collection;

interface HadithCollectionInterface
{
    public function find(int | string $id): ?HadithCollection;
    public function store(array $data): HadithCollection;
    public function update(array $data, HadithCollection $collection): bool;
    public function status(HadithCollection | string $collection): bool;

    /**
     * Count what is really imported and store it: book_count, chapter_count and imported_hadith_count of the collection,
     * and chapter_count, imported_hadith_count and the hadith_count of the chapters for the given books.
     *
     * Call it at the end of every import. The numbers of the source (total_hadith, hadith_count of a book) stay.
     *
     * @param int[] $bookIds
     */
    public function refreshStats(int $collectionId, array $bookIds = []): void;

    /** Every collection, active or not, with books_count, books_with_chapters_count and books_with_hadiths_count. */
    public function getAllWithBookCount(): Collection;

    /** Id, type and name of every collection, for pickers and filters. */
    public function getOptions(): Collection;

    // API
    public function getPaginatedWithFilters(array $filters, int $perPage): CursorPaginator;
}
