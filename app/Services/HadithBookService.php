<?php
namespace App\Services;

use App\Http\Resources\Api\HadithBookResource;
use App\Repository\Hadith\HadithBookInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class HadithBookService
{
    public function __construct(
        protected HadithBookInterface $hadithBookRepository
    ) {}

    public function getBooks(array $filters, int $perPage = 10): AnonymousResourceCollection
    {
        $paginatedBooks = $this->hadithBookRepository->getPaginatedWithFilters($filters, $perPage);

        return HadithBookResource::collection($paginatedBooks);
    }
}
