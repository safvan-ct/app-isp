<?php
namespace App\Repository\Quran;

use App\Models\QuranVerseTranslation;
use Illuminate\Database\Eloquent\Builder;

class QuranVerseTranslationRepository implements QuranVerseTranslationInterface
{
    public function dataTable(int | string | null $chapterId, ?string $lang): Builder
    {
        return QuranVerseTranslation::query()->where('quran_chapter_id', $chapterId)->where('lang', $lang);
    }

    public function find(int | string $id): ?QuranVerseTranslation
    {
        return QuranVerseTranslation::find($id);
    }

    public function update(array $data, QuranVerseTranslation $translation): bool
    {
        return $translation->update($data);
    }

    public function status(QuranVerseTranslation | string $translation): bool
    {
        if (! $translation instanceof QuranVerseTranslation) {
            $translation = QuranVerseTranslation::findOrFail($translation);
        }

        return $translation->update(['is_active' => ! $translation->is_active]);
    }
}
