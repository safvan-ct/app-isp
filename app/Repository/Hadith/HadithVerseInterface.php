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

    /** @return array{total_verses:int, active_verses:int, total_in_scope:int} */
    public function getStats(int $bookId, ?int $chapterId = null): array;
    public function paginateForAdmin(int $bookId, ?int $chapterId, int $perPage): LengthAwarePaginator;
    public function paginateByChapter(int $chapterId, int $perPage, int | string | null $hadithNumber = null): LengthAwarePaginator;
    public function findByBookAndNumber(int | string $bookId, int | string $hadithNumber): ?HadithVerse;
    public function getReference(int $bookId, int | string $hadithNumber): Collection;
    public function getVersesByChapter(int | string | null $chapterId, ?string $search = null): Collection;
    public function getPaginatedVersesWithFilters(HadithChapter $chapter, array $filters, int $perPage): CursorPaginator;
    public function getByBookAndNumber(int $hadithNumber, HadithBook $book, ?string $lang = null): HadithVerse;
}
