<?php
namespace App\Repository\Hadith;

use App\Models\HadithBook;
use App\Models\HadithChapter;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface HadithChapterInterface
{
    public function dataTable(int | string | null $bookId): Builder;
    public function find(int | string $id): ?HadithChapter;
    public function update(array $data, HadithChapter $chapter): bool;
    public function status(HadithChapter | string $chapter): bool;

    /** Recount hadiths from real rows for one chapter, one book or everything. Returns the number of chapters updated. */
    public function resetCounts(?int $chapterId = null, ?int $bookId = null): int;

    /** @return array{total_chapters:int, active_chapters:int, total_hadiths:int|string} */
    public function getStats(?int $bookId = null): array;
    public function paginateForAdmin(?int $bookId, int $perPage): LengthAwarePaginator;
    public function getByBook(int | string $bookId): Collection;
    public function getWithAll(int | string $id, int | string | null $hadithNumber = null): ?HadithChapter;
    public function getChapters(int | string | null $bookId, ?string $name = null): Collection;
    public function getPaginatedChaptersWithFilters(HadithBook $book, array $filters, int $perPage): CursorPaginator | Collection;
    public function getBySlugAndBook(string $slug, HadithBook $book, ?string $lang = null): HadithChapter;
}
