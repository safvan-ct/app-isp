<?php
namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuranChapter\StoreRequest;
use App\Models\QuranChapter;
use App\Repository\Quran\QuranChapterInterface;
use App\Services\QuranChapterImportService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;

class QuranChapterController extends Controller implements HasMiddleware
{
    public function __construct(
        protected QuranChapterInterface $quranChapterRepository,
        protected QuranChapterImportService $importService,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view quran-chapters'), only: ['index']),
            new Middleware(PermissionMiddleware::using('update quran-chapter'), only: ['update', 'import']),
            new Middleware(PermissionMiddleware::using('active quran-chapter'), only: ['status']),
        ];
    }

    public function index(Request $request): View
    {
        $filters = [
            'search'     => $request->string('search')->trim()->value(),
            'revelation' => $request->string('revelation')->value(),
            'status'     => $request->string('status')->value(),
        ];

        return view('cms.quran.chapters', [
            'chapters' => $this->quranChapterRepository->paginateForCms($filters, $this->perPage($request)),
            'stats'    => $this->quranChapterRepository->getStats($filters),
            'filters'  => $filters,
        ]);
    }

    public function import(): JsonResponse
    {
        $result = $this->importService->importChapters(Auth::id());

        return response()->json($result, $result['status'] ? 200 : 500);
    }

    public function update(StoreRequest $request, QuranChapter $quranChapter): JsonResponse
    {
        try {
            $this->quranChapterRepository->update($request->validated(), $quranChapter);
            return response()->json(['message' => 'Chapter updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function status(QuranChapter $quranChapter): JsonResponse
    {
        try {
            $this->quranChapterRepository->status($quranChapter);
            return response()->json(['message' => 'Chapter status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
