<?php
namespace App\Repository\Quran;

use App\Models\QuranChapter;
use App\Models\QuranVerse;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface QuranVerseInterface
{
    public function find(int | string $id): ?QuranVerse;
    public function update(array $data, QuranVerse $verse): bool;
    public function status(QuranVerse | string $verse): bool;

    /**
     * The verses have "allTranslations" in the chosen language only.
     *
     * @param array{lang:string, chapter_id?:int, search?:string, status?:string} $filters
     */
    public function paginateForCms(array $filters, int $perPage): LengthAwarePaginator;

    /** @return array{total:int, active:int, untranslated:int} Of the filtered verses, whatever their visibility */
    public function getStats(array $filters): array;

    public function getPaginatedVersesWithFilters(QuranChapter $chapter, array $filters, int $perPage): CursorPaginator;
    public function getByChapterAndNumber(int $verseNumber, QuranChapter $chapter, ?string $lang = null): QuranVerse;
}
