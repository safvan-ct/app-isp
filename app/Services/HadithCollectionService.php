<?php
namespace App\Services;

use App\Http\Resources\Api\HadithCollectionResource;
use App\Repository\Hadith\HadithCollectionInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class HadithCollectionService
{
    public function __construct(
        protected HadithCollectionInterface $hadithCollectionRepository
    ) {}

    public function getCollections(array $filters, int $perPage = 15): AnonymousResourceCollection
    {
        $collections = $this->hadithCollectionRepository->getPaginatedWithFilters($filters, $perPage);

        return HadithCollectionResource::collection($collections);
    }
}
