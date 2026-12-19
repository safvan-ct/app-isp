<?php
namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\HadithBook\StoreRequest;
use App\Models\HadithBook;
use App\Repository\Hadith\HadithBookInterface;
use App\Repository\Hadith\HadithCollectionInterface;
use App\Services\HadithBookImportService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Yajra\DataTables\Facades\DataTables;

class HadithBookController extends Controller implements HasMiddleware
{
    public function __construct(
        protected HadithBookInterface $hadithBookRepository,
        protected HadithCollectionInterface $hadithCollectionRepository,
        protected HadithBookImportService $importService,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view hadith-books'), only: ['index', 'dataTable']),
            new Middleware(PermissionMiddleware::using('update hadith-book'), only: ['update', 'import', 'resetCounts']),
            new Middleware(PermissionMiddleware::using('active hadith-book'), only: ['status']),
        ];
    }

    public function index(Request $request): View | JsonResponse
    {
        $books = $this->hadithBookRepository->getAllByPriority();
        $stats = [
            'total_books'    => $books->count(),
            'total_chapters' => $books->sum('chapter_count'),
            'total_hadiths'  => $books->sum('hadith_count'),
            'active_books'   => $books->where('is_active', true)->count(),
        ];

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(compact('books', 'stats'));
        }

        $collections          = $this->hadithCollectionRepository->getOptions();
        $selectedCollectionId = $request->filled('collection_id') ? (int) $request->collection_id : null;

        return view('cms.hadith.book', compact('books', 'stats', 'collections', 'selectedCollectionId'));
    }

    public function dataTable(): JsonResponse
    {
        return DataTables::of($this->hadithBookRepository->dataTable())->make(true);
    }

    public function update(StoreRequest $request, HadithBook $hadithBook): JsonResponse
    {
        try {
            $this->hadithBookRepository->update($request->validated(), $hadithBook);
            return response()->json(['message' => 'Hadith book updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function status(HadithBook $hadithBook): JsonResponse
    {
        try {
            $this->hadithBookRepository->status($hadithBook);
            return response()->json(['message' => 'Hadith book status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function import(): JsonResponse
    {
        try {
            $result = $this->importService->importBooks();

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
     * Reset chapter_count and hadith_count on all books (or one book) from real DB counts.
     */
    public function resetCounts(Request $request): JsonResponse
    {
        try {
            $bookId  = $request->filled('book_id') ? (int) $request->book_id : null;
            $updated = $this->hadithBookRepository->resetCounts($bookId);
            $scope   = $bookId ? "book ID {$bookId}" : 'all books';

            return response()->json([
                'status'  => true,
                'message' => "Counts reset for {$scope}. {$updated} book(s) updated.",
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
