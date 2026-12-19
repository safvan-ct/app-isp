<?php
namespace App\Repository\Quran;

use App\Models\QuranVerse;
use App\Models\QuranVerseTranslation;
use Illuminate\Support\Collection;

class QuranVerseTranslationRepository implements QuranVerseTranslationInterface
{
    public function find(int | string $id): ?QuranVerseTranslation
    {
        return QuranVerseTranslation::find($id);
    }

    public function getByVerse(int $verseId): Collection
    {
        return QuranVerseTranslation::where('quran_verse_id', $verseId)->orderBy('lang')->get();
    }

    public function store(array $data): QuranVerseTranslation
    {
        $verse = QuranVerse::findOrFail($data['quran_verse_id']);

        return QuranVerseTranslation::create($verse->only('quran_chapter_id', 'number_in_chapter') + $data);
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
