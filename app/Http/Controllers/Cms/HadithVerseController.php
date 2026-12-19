<?php
namespace App\Http\Controllers\Cms;

use App\Enums\HadithCollectionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\HadithVerse\ImportRequest;
use App\Http\Requests\HadithVerse\StoreRequest;
use App\Models\HadithVerse;
use App\Repository\Hadith\HadithBookInterface;
use App\Repository\Hadith\HadithChapterInterface;
use App\Repository\Hadith\HadithVerseInterface;
use App\Services\HadithVerseImportService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Yajra\DataTables\Facades\DataTables;

class HadithVerseController extends Controller implements HasMiddleware
{
    public function __construct(
        protected HadithBookInterface $hadithBookRepository,
        protected HadithChapterInterface $hadithChapterRepository,
        protected HadithVerseInterface $hadithVerseRepository,
        protected HadithVerseImportService $importService,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view hadith-verses'), only: ['index', 'dataTable', 'chapter']),
            new Middleware(PermissionMiddleware::using('update hadith-verse'), only: ['update', 'import']),
            new Middleware(PermissionMiddleware::using('active hadith-verse'), only: ['status']),
        ];
    }

    public function index(Request $request): View
    {
        $books    = $this->hadithBookRepository->getOptions();
        $book     = $books->firstWhere('id', $request->integer('book_id'));
        $chapters = $book ? $this->hadithChapterRepository->getByBook($book->id) : collect();
        $filters  = [
            // A link with only a book also selects its collection.
            'collection_id' => $book?->hadith_collection_id ?? ($request->integer('collection_id') ?: null),
            'book_id'       => $book?->id,
            'chapter_id'    => $chapters->firstWhere('id', $request->integer('chapter_id'))?->id,
            'search'        => $request->string('search')->trim()->value(),
            'status'        => $request->string('status')->value(),
        ];

        return view('cms.hadith.verse', compact('books', 'chapters', 'filters') + [
            'verses' => $this->hadithVerseRepository->paginateForCms($filters, $this->perPage($request)),
            'stats'  => $this->hadithVerseRepository->getStats($filters),
            'types'  => HadithCollectionType::cases(),
        ]);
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

    public function import(ImportRequest $request): JsonResponse
    {
        $log = $this->importService->queue(
            HadithCollectionType::from($request->validated('type')),
            $request->validated('collection_id'),
            $request->validated('book_id'),
            Auth::id()
        );

        return response()->json(['status' => true, 'message' => 'Import started: ' . $log->title, 'log_id' => $log->id], 202);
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
