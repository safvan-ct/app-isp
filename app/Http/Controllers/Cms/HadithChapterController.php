<?php
namespace App\Http\Controllers\Cms;

use App\Enums\HadithCollectionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\HadithChapter\ImportRequest;
use App\Http\Requests\HadithChapter\StoreRequest;
use App\Models\HadithChapter;
use App\Repository\Hadith\HadithBookInterface;
use App\Repository\Hadith\HadithChapterInterface;
use App\Services\HadithChapterImportService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Yajra\DataTables\Facades\DataTables;

class HadithChapterController extends Controller implements HasMiddleware
{
    public function __construct(
        protected HadithBookInterface $hadithBookRepository,
        protected HadithChapterInterface $hadithChapterRepository,
        protected HadithChapterImportService $importService,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view hadith-chapters'), only: ['index', 'dataTable']),
            new Middleware(PermissionMiddleware::using('update hadith-chapter'), only: ['update', 'import', 'resetCounts']),
            new Middleware(PermissionMiddleware::using('active hadith-chapter'), only: ['status']),
        ];
    }

    public function index(Request $request): View | JsonResponse
    {
        $books   = $this->hadithBookRepository->getOptions();
        $book    = $books->firstWhere('id', $request->integer('book_id'));
        $filters = [
            // A link with only a book also selects its collection.
            'collection_id' => $book?->hadith_collection_id ?? ($request->integer('collection_id') ?: null),
            'book_id'       => $book?->id,
            'search'        => $request->string('search')->trim()->value(),
            'status'        => $request->string('status')->value(),
        ];

        $perPage = $request->integer('per_page');
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $chapters = $this->hadithChapterRepository->paginateForCms($filters, $perPage);
        $stats    = $this->hadithChapterRepository->getStats($filters);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(compact('chapters', 'stats'));
        }

        return view('cms.hadith.chapter', compact('books', 'chapters', 'stats', 'filters') + [
            'types' => HadithCollectionType::cases(),
        ]);
    }

    public function dataTable(Request $request): JsonResponse
    {
        return DataTables::of($this->hadithChapterRepository->dataTable($request->book_id))->make(true);
    }

    public function update(StoreRequest $request, HadithChapter $hadithChapter): JsonResponse
    {
        try {
            $this->hadithChapterRepository->update($request->validated(), $hadithChapter);
            return response()->json(['message' => 'Hadith chapter updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function status(HadithChapter $hadithChapter): JsonResponse
    {
        try {
            $this->hadithChapterRepository->status($hadithChapter);
            return response()->json(['message' => 'Hadith chapter status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function import(ImportRequest $request): JsonResponse
    {
        $result = $this->importService->importChapters(
            HadithCollectionType::from($request->validated('type')),
            $request->validated('collection_id'),
            $request->validated('book_id'),
            Auth::id()
        );

        return response()->json($result, $result['status'] ? 200 : 500);
    }

    /**
     * Reset hadith_count for all chapters (or one book / one chapter) from real DB verse counts.
     */
    public function resetCounts(Request $request): JsonResponse
    {
        try {
            $chapterId = $request->filled('chapter_id') ? (int) $request->chapter_id : null;
            $bookId    = $request->filled('book_id') ? (int) $request->book_id : null;
            $updated   = $this->hadithChapterRepository->resetCounts($chapterId, $bookId);

            $scope = match (true) {
                (bool) $chapterId => "chapter ID {$chapterId}",
                (bool) $bookId    => "all chapters of book ID {$bookId}",
                default           => 'all chapters',
            };

            return response()->json([
                'status'  => true,
                'message' => "Hadith counts reset for {$scope}. {$updated} chapter(s) updated.",
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
