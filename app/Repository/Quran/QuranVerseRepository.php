<?php
namespace App\Repository\Quran;

use App\Models\QuranChapter;
use App\Models\QuranVerse;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class QuranVerseRepository implements QuranVerseInterface
{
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

    public function paginateForCms(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->forCms($filters)
            ->with(['chapter:id,name', 'chapter.translations', 'allTranslations' => fn($q) => $q->where('lang', $filters['lang'])])
            ->when($filters['status'] ?? null, fn($q, $status) => $q->where('is_active', $status === 'active'))
            ->orderBy('quran_chapter_id')
            ->orderBy('number_in_chapter')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getStats(array $filters): array
    {
        $query = $this->forCms($filters);

        return [
            'total'        => (clone $query)->count(),
            'active'       => (clone $query)->active()->count(),
            'untranslated' => (clone $query)->whereDoesntHave('allTranslations', fn($q) => $q->where('lang', $filters['lang']))->count(),
        ];
    }

    private function forCms(array $filters): Builder
    {
        return QuranVerse::query()
            ->when($filters['chapter_id'] ?? null, fn($q, $id) => $q->where('quran_chapter_id', $id))
            ->when($filters['search'] ?? null, fn($q, $search) => ctype_digit($search)
                ? $q->where('number_in_chapter', $search)
                : $q->where(fn($q) => $q
                    ->where('text', 'like', "%{$search}%")
                    ->orWhereHas('allTranslations', fn($q) => $q->where('lang', $filters['lang'])->where('text', 'like', "%{$search}%"))));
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
