<?php
namespace App\Repository\Hadith;

use App\Models\HadithCollectionTranslation;
use Illuminate\Support\Collection;

interface HadithCollectionTranslationInterface
{
    public function getByCollection(int | string $collectionId): Collection;
    public function find(int | string $id): ?HadithCollectionTranslation;
    public function store(array $data): HadithCollectionTranslation;
    public function update(array $data, HadithCollectionTranslation $translation): bool;
    public function status(HadithCollectionTranslation | string $translation): bool;
}
