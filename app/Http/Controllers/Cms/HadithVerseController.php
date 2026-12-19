<?php
namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\HadithVerse\StoreRequest;
use App\Models\HadithVerse;
use App\Repository\Hadith\HadithBookInterface;
use App\Repository\Hadith\HadithChapterInterface;
use App\Repository\Hadith\HadithVerseInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Yajra\DataTables\Facades\DataTables;

class HadithVerseController extends Controller implements HasMiddleware
{
    public function __construct(
        protected HadithBookInterface $hadithBookRepository,
        protected HadithChapterInterface $hadithChapterRepository,
        protected HadithVerseInterface $hadithVerseRepository,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view hadith-verses'), only: ['index', 'dataTable', 'chapter']),
            new Middleware(PermissionMiddleware::using('update hadith-verse'), only: ['update']),
            new Middleware(PermissionMiddleware::using('active hadith-verse'), only: ['status']),
        ];
    }

    public function index(Request $request): View
    {
        $selectedBookId    = $request->filled('book_id') ? (int) $request->book_id : null;
        $selectedChapterId = $request->filled('chapter_id') ? (int) $request->chapter_id : null;

        $books    = $this->hadithBookRepository->getOptions();
        $chapters = collect();
        $verses   = collect();
        $stats    = ['total_verses' => 0, 'active_verses' => 0, 'total_in_scope' => 0];

        if ($selectedBookId) {
            $chapters = $this->hadithChapterRepository->getByBook($selectedBookId);
            $verses   = $this->hadithVerseRepository->paginateForCms($selectedBookId, $selectedChapterId, 25);
            $stats    = $this->hadithVerseRepository->getStats($selectedBookId, $selectedChapterId);
        }

        $stats += [
            'selected_book'    => $selectedBookId ? $books->firstWhere('id', $selectedBookId) : null,
            'selected_chapter' => $selectedChapterId ? $chapters->firstWhere('id', $selectedChapterId) : null,
        ];

        return view('cms.hadith.verse', compact(
            'books', 'chapters', 'verses', 'stats',
            'selectedBookId', 'selectedChapterId'
        ));
    }

    public function dataTable(Request $request): JsonResponse
    {
        return DataTables::of($this->hadithVerseRepository->dataTable($request->book_id, $request->chapter_id))->make(true);
    }

    /** Chapters of a book, for the chapter picker. */
    public function chapter(string $bookId): JsonResponse
    {
        return response()->json($this->hadithChapterRepository->getByBook($bookId));
    }

    public function update(StoreRequest $request, HadithVerse $hadithVerse): JsonResponse
    {
        try {
            $this->hadithVerseRepository->update($request->validated(), $hadithVerse);
            return response()->json(['message' => 'Hadith updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function status(HadithVerse $hadithVerse): JsonResponse
    {
        try {
            $this->hadithVerseRepository->status($hadithVerse);
            return response()->json(['message' => 'Hadith status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
