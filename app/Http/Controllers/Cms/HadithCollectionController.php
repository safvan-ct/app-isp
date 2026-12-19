<?php
namespace App\Http\Controllers\Cms;

use App\Enums\HadithCollectionType;
use App\Enums\HadithImportType;
use App\Enums\HadithSetupState;
use App\Http\Controllers\Controller;
use App\Http\Requests\HadithCollection\ImportRequest;
use App\Http\Requests\HadithCollection\StoreRequest;
use App\Models\HadithCollection;
use App\Repository\Hadith\HadithCollectionInterface;
use App\Repository\Hadith\HadithImportLogInterface;
use App\Services\HadithCollectionImportService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;

class HadithCollectionController extends Controller implements HasMiddleware
{
    public function __construct(
        protected HadithCollectionInterface $hadithCollectionRepository,
        protected HadithImportLogInterface $hadithImportLogRepository,
        protected HadithCollectionImportService $importService,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view hadith-collections'), only: ['index']),
            new Middleware(PermissionMiddleware::using('store hadith-collection'), only: ['store']),
            new Middleware(PermissionMiddleware::using('update hadith-collection'), only: ['update', 'import']),
            new Middleware(PermissionMiddleware::using('active hadith-collection'), only: ['status']),
        ];
    }

    public function index(): View
    {
        $collections = $this->hadithCollectionRepository->getAllWithBookCount();
        $finished    = collect([HadithImportType::BOOKS, HadithImportType::CHAPTERS, HadithImportType::VERSES])
            ->map(fn(HadithImportType $type) => $this->hadithImportLogRepository->finishedCollectionIds($type));

        return view('cms.hadith.collection', [
            'collections' => $collections,
            'types'       => HadithCollectionType::cases(),
            'states'      => $collections->toBase()->mapWithKeys(fn(HadithCollection $collection) => [
                $collection->id => HadithSetupState::ofCollection($collection, ...$finished->map(fn(array $ids) => in_array($collection->id, $ids))),
            ]),
        ]);
    }

    public function store(StoreRequest $request): JsonResponse
    {
        try {
            $this->hadithCollectionRepository->store($request->validated());
            return response()->json(['message' => 'Hadith collection created successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update(StoreRequest $request, HadithCollection $hadithCollection): JsonResponse
    {
        try {
            $this->hadithCollectionRepository->update($request->validated(), $hadithCollection);
            return response()->json(['message' => 'Hadith collection updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function status(HadithCollection $hadithCollection): JsonResponse
    {
        try {
            $this->hadithCollectionRepository->status($hadithCollection);
            return response()->json(['message' => 'Hadith collection status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function import(ImportRequest $request): JsonResponse
    {
        $type   = HadithCollectionType::from($request->validated('type'));
        $result = $this->importService->importCollections($type, Auth::id());

        return response()->json($result, $result['status'] ? 200 : 500);
    }
}
