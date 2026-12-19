<?php
namespace App\Repository\Quran;

use App\Models\QuranChapterTranslation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface QuranChapterTranslationInterface
{
    public function dataTable(int | string | null $chapterId): Builder;
    public function find(int | string $id): ?QuranChapterTranslation;
    public function store(array $data): QuranChapterTranslation;
    public function update(array $data, QuranChapterTranslation $translation): bool;
    public function status(QuranChapterTranslation | string $translation): bool;
    public function getChapters(?int $chapterId, string $lang = 'en'): Collection;
}
