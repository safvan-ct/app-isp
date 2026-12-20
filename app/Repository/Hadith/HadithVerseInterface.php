<?php
namespace App\Repository\Hadith;

use App\Models\HadithBook;
use App\Models\HadithChapter;
use App\Models\HadithVerse;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface HadithVerseInterface
{
    public function dataTable(int | string | null $bookId, int | string | null $chapterId = null): Builder;
    public function find(int | string $id): ?HadithVerse;
    public function update(array $data, HadithVerse $verse): bool;
    public function status(HadithVerse | string $verse): bool;

    /**
     * @param  array{collection_id?:?int, book_id?:?int, chapter_id?:?int, search?:?string, status?:?string}  $filters  status: active | inactive
     * @return array{total_verses:int, active_verses:int, books:int, without_english:int} Not limited by status
     */
    public function getStats(array $filters = []): array;

    /** Takes the filters of getStats(). */
    public function paginateForCms(array $filters, int $perPage): LengthAwarePaginator;

    /** Visible hadiths of a book for the public pages, also when the book has no chapters. "8" finds "8 a" too. */
    public function paginateForWeb(int $bookId, int $perPage, ?int $chapterId = null, ?string $number = null): LengthAwarePaginator;
    public function getReference(int $bookId, string $hadithNumber): Collection;
    public function getVersesByChapter(int | string | null $chapterId, ?string $search = null): Collection;

    /** Null chapter = every hadith of the book. */
    public function getPaginatedVersesWithFilters(HadithBook $book, ?HadithChapter $chapter, array $filters, int $perPage): CursorPaginator;

    /** Numbers can repeat in a book: gives the first one. */
    public function getByBookAndNumber(string $hadithNumber, HadithBook $book, ?string $lang = null): HadithVerse;

    /**
     * A visible hadith in the visible books of a collection, with its book (id and slug).
     * "8" finds "8 a" when there is no plain "8". When several books have the number, $preferredBookSlug comes first.
     */
    public function findInCollection(string $type, string $collectionSlug, string $hadithNumber, ?string $preferredBookSlug = null): ?HadithVerse;
}
