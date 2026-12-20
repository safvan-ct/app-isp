<?php
namespace App\Repository\Hadith;

use App\Models\HadithCollection;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

interface HadithCollectionInterface
{
    public function find(int | string $id): ?HadithCollection;
    public function store(array $data): HadithCollection;
    public function update(array $data, HadithCollection $collection): bool;
    public function status(HadithCollection | string $collection): bool;

    /** Deletes its books, chapters, hadiths and their translations too. Check countLessonReferences() first. */
    public function destroy(HadithCollection $collection): bool;

    /** How many lesson references point to hadiths of this collection. They would be deleted with it. */
    public function countLessonReferences(HadithCollection $collection): int;

    /**
     * Count what is really imported and store it: book_count, chapter_count and imported_hadith_count of the collection,
     * and chapter_count, imported_hadith_count and the hadith_count of the chapters for the given books.
     *
     * Call it at the end of every import. The numbers of the source (total_hadith, hadith_count of a book) stay.
     *
     * @param int[] $bookIds
     */
    public function refreshStats(int $collectionId, array $bookIds = []): void;

    /**
     * Switch off what has no hadiths, and switch on again what an import had switched off but has hadiths now.
     * What staff decided stays. Call it after refreshStats(), because it uses those numbers.
     *
     * @param  int[]  $bookIds  Books that were asked for without an error; their chapters are included
     * @param  bool  $wholeCollection  Every book was asked for, so the collection itself can be judged too
     */
    public function hideEmpty(int $collectionId, array $bookIds, bool $wholeCollection): void;

    /**
     * Make visible what an import has hidden and what has hadiths now. It hides nothing, and what staff decided stays.
     * Call it after refreshStats(), because it uses those numbers.
     *
     * @return int How many collections, books and chapters are visible again
     */
    public function showFilled(int $collectionId, array $bookIds): int;

    /** @return array{book:int, chapter:int, collection:int} How many hideEmpty() has hidden since then, in this collection */
    public function countHiddenSince(int $collectionId, Carbon $since): array;

    /** Every collection, active or not, with books_count, books_with_chapters_count and books_with_hadiths_count. */
    public function getAllWithBookCount(): Collection;

    /** Id, type and name of every collection, for pickers and filters. */
    public function getOptions(): Collection;

    // API
    public function getPaginatedWithFilters(array $filters, int $perPage): CursorPaginator;
}
