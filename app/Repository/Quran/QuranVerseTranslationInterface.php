<?php
namespace App\Repository\Quran;

use App\Models\QuranVerseTranslation;
use Illuminate\Database\Eloquent\Builder;

interface QuranVerseTranslationInterface
{
    public function dataTable(int | string | null $chapterId, ?string $lang): Builder;
    public function find(int | string $id): ?QuranVerseTranslation;
    public function update(array $data, QuranVerseTranslation $translation): bool;
    public function status(QuranVerseTranslation | string $translation): bool;
}
