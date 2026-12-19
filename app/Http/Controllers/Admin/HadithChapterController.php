<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
        $selectedBookId = $request->filled('book_id') ? (int) $request->book_id : null;

        $books    = $this->hadithBookRepository->getAllByPriority();
        $chapters = $this->hadithChapterRepository->paginateForAdmin($selectedBookId, (int) $request->get('per_page', 12));
        $stats    = $this->hadithChapterRepository->getStats($selectedBookId) + [
            'selected_book' => $selectedBookId ? $books->firstWhere('id', $selectedBookId) : null,
        ];

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(compact('chapters', 'stats'));
        }

        return view('admin.hadith.chapter', compact('books', 'chapters', 'stats', 'selectedBookId'));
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

    public function import(Request $request): JsonResponse
    {
        try {
            $result = $this->importService->importChapters($request->filled('book_id') ? (int) $request->book_id : null);

            if (! $result['status']) {
                return response()->json(['status' => false, 'message' => $result['message']], 400);
            }

            return response()->json([
                'status'   => true,
                'message'  => $result['message'],
                'warnings' => $result['warnings'] ?? [],
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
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
