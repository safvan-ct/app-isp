<?php
namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\HadithCollectionTranslation\StoreRequest;
use App\Models\HadithCollectionTranslation;
use App\Repository\Hadith\HadithCollectionInterface;
use App\Repository\Hadith\HadithCollectionTranslationInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;

class HadithCollectionTranslationController extends Controller implements HasMiddleware
{
    public function __construct(
        protected HadithCollectionInterface $hadithCollectionRepository,
        protected HadithCollectionTranslationInterface $hadithCollectionTranslationRepository,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view hadith-collection-translations'), only: ['index']),
            new Middleware(PermissionMiddleware::using('store hadith-collection-translation'), only: ['store']),
            new Middleware(PermissionMiddleware::using('update hadith-collection-translation'), only: ['update']),
            new Middleware(PermissionMiddleware::using('active hadith-collection-translation'), only: ['status']),
        ];
    }

    public function index(string | int $collectionId, ?string $translationId = null): View
    {
        $collection = $this->hadithCollectionRepository->find($collectionId);
        abort_if(! $collection, 404);

        $translation  = $translationId ? $this->hadithCollectionTranslationRepository->find($translationId) : null;
        $translations = $this->hadithCollectionTranslationRepository->getByCollection($collectionId);

        return view('cms.hadith.collection-translation', compact('collection', 'translation', 'translations'));
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $redirect = to_route('cms.hadith-collection-translations.index', [$request->hadith_collection_id]);

        try {
            $this->hadithCollectionTranslationRepository->store($request->validated() + ['created_by' => Auth::id()]);
            return $redirect->with('success', 'Collection translation created successfully');
        } catch (Exception $e) {
            return $redirect->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(StoreRequest $request, HadithCollectionTranslation $hadithCollectionTranslation): RedirectResponse
    {
        try {
            $this->hadithCollectionTranslationRepository->update($request->validated() + ['created_by' => Auth::id()], $hadithCollectionTranslation);
            return to_route('cms.hadith-collection-translations.index', [$request->hadith_collection_id])
                ->with('success', 'Collection translation updated successfully');
        } catch (Exception $e) {
            return to_route('cms.hadith-collection-translations.index', [$request->hadith_collection_id, $hadithCollectionTranslation->id])
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function status(HadithCollectionTranslation $hadithCollectionTranslation): JsonResponse
    {
        try {
            $this->hadithCollectionTranslationRepository->status($hadithCollectionTranslation);
            return response()->json(['message' => 'Collection translation status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
