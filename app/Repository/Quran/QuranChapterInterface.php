<?php
namespace App\Repository\Quran;

use App\Models\QuranChapter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface QuranChapterInterface
{
    public function dataTable(): Builder;
    public function find(int | string $id): ?QuranChapter;
    public function update(array $data, QuranChapter $chapter): bool;
    public function status(QuranChapter | string $chapter): bool;
    public function getAll(): Collection;
    public function getWithTranslations(): Collection;
    public function getWithVerses(int | string $id): ?QuranChapter;
    public function getPaginatedChaptersWithFilters(array $filters, int $perPage): array;
    public function getBySlug(string $slug, ?string $lang = null): QuranChapter;
}
