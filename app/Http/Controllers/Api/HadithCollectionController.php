<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\GetHadithCollectionsRequest;
use App\Services\HadithCollectionService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class HadithCollectionController extends Controller
{
    public function __construct(
        protected HadithCollectionService $hadithCollectionService
    ) {}

    public function index(GetHadithCollectionsRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $perPage = (int) ($validated['per_page'] ?? 15);
        $filters = array_intersect_key($validated, array_flip(['type', 'translation']));

        return $this->hadithCollectionService->getCollections($filters, $perPage);
    }
}
