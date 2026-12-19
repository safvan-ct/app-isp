<?php
namespace App\Repository\Quran;

use App\Models\QuranChapter;
use App\Models\QuranVerse;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class QuranVerseRepository implements QuranVerseInterface
{
    public function dataTable(int | string | null $chapterId): Builder
    {
        return QuranVerse::query()->where('quran_chapter_id', $chapterId);
    }

    public function find(int | string $id): ?QuranVerse
    {
        return QuranVerse::find($id);
    }

    public function update(array $data, QuranVerse $verse): bool
    {
        return $verse->update($data);
    }

    public function status(QuranVerse | string $verse): bool
    {
        if (! $verse instanceof QuranVerse) {
            $verse = QuranVerse::findOrFail($verse);
        }

        return $verse->update(['is_active' => ! $verse->is_active]);
    }

    public function getVerses(int $chapterId, ?int $ayahNumber = null): Collection
    {
        return QuranVerse::select(['id', 'number_in_chapter', 'text'])
            ->where('quran_chapter_id', $chapterId)
            ->when($ayahNumber, fn($q) => $q->where('number_in_chapter', $ayahNumber))
            ->active()
            ->get();
    }

    public function getByNumberRange(int $chapterId, int $from, int $to): Collection
    {
        return QuranVerse::select('id', 'quran_chapter_id', 'number_in_chapter', 'text')
            ->with([
                'translations',
                'chapter' => fn($q) => $q->select('id', 'name')->with('translations'),
            ])
            ->where('quran_chapter_id', $chapterId)
            ->whereBetween('number_in_chapter', [$from, $to])
            ->active()
            ->get();
    }

    public function getPaginatedVersesWithFilters(QuranChapter $chapter, array $filters, int $perPage): CursorPaginator
    {
        $query = QuranVerse::query()
            ->select('id', 'quran_chapter_id', 'number_in_chapter', 'text', 'juz', 'manzil', 'ruku', 'hizb_quarter', 'sajda', 'is_active')
            ->where('quran_chapter_id', $chapter->id);

        $active = isset($filters['active']) ? filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN) : true;
        $query->where('is_active', $active);

        // Eager load translations
        $query->with(['translations' => function ($q) use ($filters) {
            $q->select('id', 'quran_chapter_id', 'quran_verse_id', 'number_in_chapter', 'lang', 'text', 'text_romanized', 'direction', 'is_active');

            if (! empty($filters['translation'])) {
                $q->where('lang', $filters['translation']);
            }

            $q->where('is_active', true);
        }]);

        return $query->orderBy('number_in_chapter', 'asc')->cursorPaginate($perPage);
    }

    public function getByChapterAndNumber(int $verseNumber, QuranChapter $chapter, ?string $lang = null): QuranVerse
    {
        return QuranVerse::where('quran_chapter_id', $chapter->id)
            ->where('number_in_chapter', $verseNumber)
            ->active()
            ->with([
                'translations' => function ($q) use ($lang) {
                    $q->select('id', 'quran_chapter_id', 'quran_verse_id', 'number_in_chapter', 'lang', 'text', 'text_romanized', 'direction', 'is_active')
                        ->when($lang, fn($q) => $q->where('lang', $lang))
                        ->where('is_active', true);
                },
            ])
            ->firstOrFail();
    }
}
