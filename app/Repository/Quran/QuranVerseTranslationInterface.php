<?php
namespace App\Repository\Quran;

use App\Models\QuranVerseTranslation;
use Illuminate\Support\Collection;

interface QuranVerseTranslationInterface
{
    public function find(int | string $id): ?QuranVerseTranslation;

    /** Every translation of a verse, also those that are switched off. */
    public function getByVerse(int $verseId): Collection;

    /** Chapter and verse number are copied from the verse. */
    public function store(array $data): QuranVerseTranslation;
    public function update(array $data, QuranVerseTranslation $translation): bool;
    public function status(QuranVerseTranslation | string $translation): bool;
}
