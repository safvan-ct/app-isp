<?php
namespace App\Repository\Hadith;

use App\Models\HadithBook;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface HadithBookInterface
{
    public function dataTable(): Builder;
    public function find(int | string $id): ?HadithBook;
    public function findBySlug(string $slug): ?HadithBook;
    public function update(array $data, HadithBook $book): bool;
    public function status(HadithBook | string $book): bool;

    /**
     * Recount chapters and hadiths from real rows, and show again what an import has hidden but has hadiths now.
     *
     * @return array{books:int, shown:int} How many books were counted, and how many rows are visible again
     */
    public function resetCounts(?int $bookId = null): array;

    /** Every book of one collection, active or not, in display order. */
    public function getByCollection(?int $collectionId): Collection;

    /** Id, name and collection of every book, for CMS book pickers (see HadithBook::displayName). */
    public function getOptions(): Collection;

    /** For the public site: active books that have hadiths. */
    public function getWithTranslations(): Collection;
    public function getWithChapters(int | string $id): ?HadithBook;
    public function getPaginatedWithFilters(array $filters, int $perPage): CursorPaginator;
    public function getBySlugWithActiveTranslation(string $slug, ?string $lang = null): HadithBook;
}
