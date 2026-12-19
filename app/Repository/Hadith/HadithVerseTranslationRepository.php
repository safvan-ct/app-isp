<?php
namespace App\Repository\Hadith;

use App\Models\HadithVerseTranslation;
use Illuminate\Database\Eloquent\Builder;

class HadithVerseTranslationRepository implements HadithVerseTranslationInterface
{
    public function dataTable(int | string | null $verseId): Builder
    {
        return HadithVerseTranslation::query()
            ->where('hadith_verse_id', $verseId)
            ->select(['id', 'hadith_verse_id', 'lang', 'narrator', 'heading', 'text', 'status_romanized', 'is_active', 'created_at']);
    }

    public function find(int | string $id): ?HadithVerseTranslation
    {
        return HadithVerseTranslation::find($id);
    }

    public function store(array $data): HadithVerseTranslation
    {
        return HadithVerseTranslation::create($data);
    }

    public function update(array $data, HadithVerseTranslation $translation): bool
    {
        return $translation->update($data);
    }

    public function status(HadithVerseTranslation | string $translation): bool
    {
        if (! $translation instanceof HadithVerseTranslation) {
            $translation = HadithVerseTranslation::findOrFail($translation);
        }

        return $translation->update(['is_active' => ! $translation->is_active]);
    }
}
