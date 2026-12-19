<?php
namespace App\Repository\Hadith;

use App\Models\HadithCollectionTranslation;
use Illuminate\Support\Collection;

class HadithCollectionTranslationRepository implements HadithCollectionTranslationInterface
{
    public function getByCollection(int | string $collectionId): Collection
    {
        return HadithCollectionTranslation::where('hadith_collection_id', $collectionId)->orderBy('id')->get();
    }

    public function find(int | string $id): ?HadithCollectionTranslation
    {
        return HadithCollectionTranslation::find($id);
    }

    public function store(array $data): HadithCollectionTranslation
    {
        return HadithCollectionTranslation::create($data);
    }

    public function update(array $data, HadithCollectionTranslation $translation): bool
    {
        return $translation->update($data);
    }

    public function status(HadithCollectionTranslation | string $translation): bool
    {
        if (! $translation instanceof HadithCollectionTranslation) {
            $translation = HadithCollectionTranslation::findOrFail($translation);
        }

        return $translation->update(['is_active' => ! $translation->is_active]);
    }
}
