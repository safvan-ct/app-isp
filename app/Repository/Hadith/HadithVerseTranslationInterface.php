<?php
namespace App\Repository\Hadith;

use App\Models\HadithVerseTranslation;
use Illuminate\Database\Eloquent\Builder;

interface HadithVerseTranslationInterface
{
    public function dataTable(int | string | null $verseId): Builder;
    public function find(int | string $id): ?HadithVerseTranslation;
    public function store(array $data): HadithVerseTranslation;
    public function update(array $data, HadithVerseTranslation $translation): bool;
    public function status(HadithVerseTranslation | string $translation): bool;
}
