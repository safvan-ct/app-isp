<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\HadithVerse\ImportJsonRequest;
use App\Http\Requests\HadithVerse\StoreRequest;
use App\Models\HadithVerse;
use App\Repository\Hadith\HadithBookInterface;
use App\Repository\Hadith\HadithChapterInterface;
use App\Repository\Hadith\HadithVerseInterface;
use App\Services\HadithJsonImportService;
use App\Services\HadithVerseImportService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Throwable;
use Yajra\DataTables\Facades\DataTables;

class HadithVerseController extends Controller implements HasMiddleware
{
    public function __construct(
        protected HadithBookInterface $hadithBookRepository,
        protected HadithChapterInterface $hadithChapterRepository,
        protected HadithVerseInterface $hadithVerseRepository,
        protected HadithVerseImportService $importService,
        protected HadithJsonImportService $jsonImportService,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view hadith-verses'), only: ['index', 'dataTable', 'chapter', 'importLog']),
            new Middleware(PermissionMiddleware::using('update hadith-verse'), only: ['update', 'import', 'importJson']),
            new Middleware(PermissionMiddleware::using('active hadith-verse'), only: ['status']),
        ];
    }

    public function index(Request $request): View
    {
        $selectedBookId    = $request->filled('book_id') ? (int) $request->book_id : null;
        $selectedChapterId = $request->filled('chapter_id') ? (int) $request->chapter_id : null;

        $books     = $this->hadithBookRepository->getAllByPriority();
        $chapters  = collect();
        $verses    = collect();
        $importLog = null;
        $stats     = ['total_verses' => 0, 'active_verses' => 0, 'total_in_scope' => 0];

        if ($selectedBookId) {
            $chapters  = $this->hadithChapterRepository->getByBook($selectedBookId);
            $verses    = $this->hadithVerseRepository->paginateForAdmin($selectedBookId, $selectedChapterId, 25);
            $stats     = $this->hadithVerseRepository->getStats($selectedBookId, $selectedChapterId);
            $importLog = $this->importService->findLog($selectedBookId, $selectedChapterId);
        }

        $stats += [
            'selected_book'    => $selectedBookId ? $books->firstWhere('id', $selectedBookId) : null,
            'selected_chapter' => $selectedChapterId ? $chapters->firstWhere('id', $selectedChapterId) : null,
        ];

        $jsonFiles = $this->jsonImportService->availableFiles();

        return view('admin.hadith.verse', compact(
            'books', 'chapters', 'verses', 'stats',
            'selectedBookId', 'selectedChapterId', 'importLog', 'jsonFiles'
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

    // ───────── Import ─────────
    public function import(Request $request): JsonResponse
    {
        try {
            $result = $this->importService->importVerses(
                $request->filled('book_id') ? (int) $request->book_id : null,
                $request->filled('chapter_id') ? (int) $request->chapter_id : null
            );

            return response()->json([
                'status'   => $result['status'],
                'message'  => $result['message'],
                'warnings' => $result['warnings'] ?? [],
                'log'      => $result['log'],
            ], $result['status'] ? 200 : 400);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Import a local database/hadees/{file}.json file, including its book,
     * chapters, verses, and English translations.
     */
    public function importJson(ImportJsonRequest $request): JsonResponse
    {
        try {
            $result = $this->jsonImportService->importFromFile($request->validated('file'), $request->boolean('force'));

            return response()->json($result, $result['status'] ? 200 : 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'status'  => false,
                'message' => 'Unexpected error during JSON import. Check the application log for details.',
            ], 500);
        }
    }

    /**
     * Return the import log for a given book + optional chapter as JSON.
     * Used by the UI on book/chapter change to display the current log state.
     */
    public function importLog(Request $request): JsonResponse
    {
        $log = $request->filled('book_id')
            ? $this->importService->findLog((int) $request->book_id, $request->filled('chapter_id') ? (int) $request->chapter_id : null)
            : null;

        return response()->json(['log' => $log ? $this->importService->logToArray($log) : null]);
    }
}
