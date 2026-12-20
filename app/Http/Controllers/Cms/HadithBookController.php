<?php
namespace App\Http\Controllers\Cms;

use App\Enums\HadithCollectionType;
use App\Enums\ImportType;
use App\Enums\HadithSetupState;
use App\Http\Controllers\Controller;
use App\Http\Requests\HadithBook\ImportRequest;
use App\Http\Requests\HadithBook\StoreRequest;
use App\Models\HadithBook;
use App\Models\HadithCollection;
use App\Repository\Hadith\HadithBookInterface;
use App\Repository\Hadith\HadithCollectionInterface;
use App\Repository\ImportLog\ImportLogInterface;
use App\Services\HadithBookImportService;
use Closure;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Yajra\DataTables\Facades\DataTables;

class HadithBookController extends Controller implements HasMiddleware
{
    public function __construct(
        protected HadithBookInterface $hadithBookRepository,
        protected HadithCollectionInterface $hadithCollectionRepository,
        protected ImportLogInterface $importLogRepository,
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

    /** The books of one collection: the chosen one, or the first that has books. */
    public function index(Request $request): View | JsonResponse
    {
        $collections          = $this->hadithCollectionRepository->getOptions();
        $selectedCollectionId = $request->filled('collection_id')
            ? (int) $request->collection_id
            : $collections->firstWhere('books_count', '>', 0)?->id;

        $books = $this->hadithBookRepository->getByCollection($selectedCollectionId);
        $stats = [
            'total_books'   => $books->count(),
            'total_hadiths' => $books->sum('imported_hadith_count'),
            'active_books'  => $books->where('is_active', true)->count(),
            'all_books'     => $collections->sum('books_count'),
        ];

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(compact('books', 'stats'));
        }

        $selected = $collections->firstWhere('id', $selectedCollectionId);
        $chapters = $this->finishedBooks(ImportType::CHAPTERS, $selected);
        $hadiths  = $this->finishedBooks(ImportType::VERSES, $selected);

        return view('cms.hadith.book', compact('books', 'stats', 'collections', 'selected') + [
            'types'  => HadithCollectionType::cases(),
            'states' => $books->toBase()->mapWithKeys(fn(HadithBook $book) => [
                $book->id => HadithSetupState::ofBook($book, $selected, $chapters($book), $hadiths($book)),
            ]),
        ]);
    }

    /** Tells for a book whether this import ran for it without errors, alone or with the whole collection. */
    private function finishedBooks(ImportType $type, ?HadithCollection $collection): Closure
    {
        $all = $collection && in_array($collection->id, $this->importLogRepository->finishedCollectionIds($type));
        $ids = $collection ? $this->importLogRepository->finishedBookIds($type, $collection->id) : [];

        return fn(HadithBook $book) => $all || in_array($book->id, $ids);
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

    public function import(ImportRequest $request): JsonResponse
    {
        $result = $this->importService->importBooks(
            HadithCollectionType::from($request->validated('type')),
            $request->validated('collection_id'),
            Auth::id(),
            $request->boolean('check')
        );

        return response()->json($result, $result['status'] ? 200 : 500);
    }

    /**
     * Count the imported chapters and hadiths of all books (or one book) again, also for their collections.
     * What an import has hidden and has hadiths now becomes visible again.
     */
    public function resetCounts(Request $request): JsonResponse
    {
        try {
            $bookId  = $request->filled('book_id') ? (int) $request->book_id : null;
            $result  = $this->hadithBookRepository->resetCounts($bookId);
            $scope   = $bookId ? "book ID {$bookId}" : 'all books';

            return response()->json([
                'status'  => true,
                'message' => "Counts reset for {$scope}. {$result['books']} book(s) updated." . ($result['shown'] ? " {$result['shown']} hidden item(s) with hadiths are visible again." : ''),
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
