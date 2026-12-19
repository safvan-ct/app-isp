<?php
namespace App\Repository\Hadith;

use App\Models\HadithBookTranslation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface HadithBookTranslationInterface
{
    public function dataTable(int | string | null $bookId): Builder;
    public function find(int | string $id): ?HadithBookTranslation;
    public function store(array $data): HadithBookTranslation;
    public function update(array $data, HadithBookTranslation $translation): bool;
    public function status(HadithBookTranslation | string $translation): bool;
    public function getBooks(?string $name, string $lang = 'en'): Collection;
}
