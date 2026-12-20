<?php
namespace App\Repository\Quran;

use App\Models\QuranChapterTranslation;
use Illuminate\Database\Eloquent\Builder;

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
}
