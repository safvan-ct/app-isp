<?php
namespace App\Repository\Quran;

use App\Models\QuranChapterTranslation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class QuranChapterTranslationRepository implements QuranChapterTranslationInterface
{
    public function dataTable(int | string | null $chapterId): Builder
    {
        return QuranChapterTranslation::query()->where('quran_chapter_id', $chapterId);
    }

    public function find(int | string $id): ?QuranChapterTranslation
    {
        return QuranChapterTranslation::find($id);
    }

    public function store(array $data): QuranChapterTranslation
    {
        return QuranChapterTranslation::create($data);
    }

    public function update(array $data, QuranChapterTranslation $translation): bool
    {
        return $translation->update($data);
    }

    public function status(QuranChapterTranslation | string $translation): bool
    {
        if (! $translation instanceof QuranChapterTranslation) {
            $translation = QuranChapterTranslation::findOrFail($translation);
        }

        return $translation->update(['is_active' => ! $translation->is_active]);
    }

    public function getChapters(?int $chapterId, string $lang = 'en'): Collection
    {
        return QuranChapterTranslation::select(['quran_chapter_id', 'name'])
            ->lang($lang)
            ->when($chapterId, fn($q) => $q->where('quran_chapter_id', $chapterId))
            ->active()
            ->get();
    }
}
