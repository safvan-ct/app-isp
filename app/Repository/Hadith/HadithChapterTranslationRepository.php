<?php
namespace App\Repository\Hadith;

use App\Models\HadithChapterTranslation;
use Illuminate\Database\Eloquent\Builder;

class HadithChapterTranslationRepository implements HadithChapterTranslationInterface
{
    public function dataTable(int | string | null $chapterId): Builder
    {
        return HadithChapterTranslation::query()
            ->where('hadith_chapter_id', $chapterId)
            ->select(['id', 'hadith_chapter_id', 'lang', 'name', 'name_romanized', 'description', 'is_active', 'created_at']);
    }

    public function find(int | string $id): ?HadithChapterTranslation
    {
        return HadithChapterTranslation::find($id);
    }

    public function store(array $data): HadithChapterTranslation
    {
        return HadithChapterTranslation::create($data);
    }

    public function update(array $data, HadithChapterTranslation $translation): bool
    {
        return $translation->update($data);
    }

    public function status(HadithChapterTranslation | string $translation): bool
    {
        if (! $translation instanceof HadithChapterTranslation) {
            $translation = HadithChapterTranslation::findOrFail($translation);
        }

        return $translation->update(['is_active' => ! $translation->is_active]);
    }
}
