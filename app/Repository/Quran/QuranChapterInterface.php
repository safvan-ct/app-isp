<?php
namespace App\Repository\Quran;

use App\Models\QuranChapter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface QuranChapterInterface
{
    public function find(int | string $id): ?QuranChapter;
    public function update(array $data, QuranChapter $chapter): bool;
    public function status(QuranChapter | string $chapter): bool;

    /** Every chapter with its translations and "verses_count", for pickers. */
    public function getOptions(): Collection;

    /** @param array{search?:string, revelation?:string, status?:string} $filters */
    public function paginateForCms(array $filters, int $perPage): LengthAwarePaginator;

    /** @return array{total:int, active:int, verses:int, incomplete:int} Of the filtered chapters, whatever their visibility */
    public function getStats(array $filters = []): array;

    public function getWithTranslations(): Collection;
    public function getWithVerses(int | string $id): ?QuranChapter;
    public function getPaginatedChaptersWithFilters(array $filters, int $perPage): array;
    public function getBySlug(string $slug, ?string $lang = null): QuranChapter;
}
