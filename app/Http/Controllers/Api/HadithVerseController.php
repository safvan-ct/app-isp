<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\GetCollectionHadithRequest;
use App\Http\Requests\Api\GetHadithVerseRequest;
use App\Http\Requests\Api\GetHadithVersesRequest;
use App\Services\HadithVerseService;

class HadithVerseController extends Controller
{
    public function __construct(
        protected HadithVerseService $hadithVerseService
    ) {}

    public function index(GetHadithVersesRequest $request, string $bookSlug, string $chapterSlug): array
    {
        $validated = $request->validated();

        $perPage = (int) ($validated['per_page'] ?? 3);

        // Filter keys only for query parameters
        $filters = array_intersect_key($validated, array_flip(['translation', 'active']));

        return $this->hadithVerseService->getVerses($bookSlug, $chapterSlug, $filters, $perPage);
    }

    public function book(GetHadithVersesRequest $request, string $bookSlug): array
    {
        $validated = $request->validated();

        return $this->hadithVerseService->getBookVerses(
            $bookSlug,
            array_intersect_key($validated, array_flip(['translation', 'active'])),
            (int) ($validated['per_page'] ?? 15)
        );
    }

    public function show(GetHadithVerseRequest $request, string $bookSlug, string $hadithNumber): array
    {
        $validated = $request->validated();

        // Filter keys only for query parameters
        $filters = array_intersect_key($validated, array_flip(['translation', 'active']));

        return $this->hadithVerseService->getVerse($bookSlug, $hadithNumber, $filters);
    }

    public function showInCollection(GetCollectionHadithRequest $request, string $type, string $collectionSlug, string $hadithNumber): array
    {
        return $this->hadithVerseService->getVerseInCollection($type, $collectionSlug, $hadithNumber, $request->validated());
    }
}
