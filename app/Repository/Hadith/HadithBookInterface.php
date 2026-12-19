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

    /** Recount chapters and hadiths from real rows. Returns the number of books updated. */
    public function resetCounts(?int $bookId = null): int;

    /** Every book, active or not, in admin display order. */
    public function getAllByPriority(): Collection;

    /** Id, name and translations only, for book pickers. */
    public function getOptions(): Collection;
    public function getWithTranslations(): Collection;
    public function getWithChapters(int | string $id): ?HadithBook;
    public function getPaginatedWithFilters(array $filters, int $perPage): CursorPaginator;
    public function getBySlugWithActiveTranslation(string $slug, ?string $lang = null): HadithBook;
}
