<?php
namespace App\Repository\Quran;

use App\Models\QuranVerseTranslation;

class QuranVerseTranslationRepository implements QuranVerseTranslationInterface
{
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
