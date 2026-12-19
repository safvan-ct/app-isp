<?php
namespace App\Repository\Quran;

use App\Models\QuranChapter;
use App\Models\QuranVerse;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface QuranVerseInterface
{
    public function dataTable(int | string | null $chapterId): Builder;
    public function find(int | string $id): ?QuranVerse;
    public function update(array $data, QuranVerse $verse): bool;
    public function status(QuranVerse | string $verse): bool;
    public function getVerses(int $chapterId, ?int $ayahNumber = null): Collection;
    public function getByNumberRange(int $chapterId, int $from, int $to): Collection;
    public function getPaginatedVersesWithFilters(QuranChapter $chapter, array $filters, int $perPage): CursorPaginator;
    public function getByChapterAndNumber(int $verseNumber, QuranChapter $chapter, ?string $lang = null): QuranVerse;
}
