<?php
namespace App\Repository\Hadith;

use App\Models\HadithChapterTranslation;
use Illuminate\Database\Eloquent\Builder;

interface HadithChapterTranslationInterface
{
    public function dataTable(int | string | null $chapterId): Builder;
    public function find(int | string $id): ?HadithChapterTranslation;
    public function store(array $data): HadithChapterTranslation;
    public function update(array $data, HadithChapterTranslation $translation): bool;
    public function status(HadithChapterTranslation | string $translation): bool;
}
