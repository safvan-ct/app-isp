<?php
namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuranVerse\ImportRequest;
use App\Http\Requests\QuranVerse\StoreRequest;
use App\Models\QuranVerse;
use App\Repository\Quran\QuranChapterInterface;
use App\Repository\Quran\QuranVerseInterface;
use App\Services\Quran\QuranSource;
use App\Services\QuranVerseImportService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;

class QuranVerseController extends Controller implements HasMiddleware
{
    public function __construct(
        protected QuranVerseInterface $quranVerseRepository,
        protected QuranChapterInterface $quranChapterRepository,
        protected QuranVerseImportService $importService,
        protected QuranSource $quranSource,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view quran-verses'), only: ['index']),
            new Middleware(PermissionMiddleware::using('update quran-verse'), only: ['update', 'import']),
            new Middleware(PermissionMiddleware::using('active quran-verse'), only: ['status']),
        ];
    }

    public function index(Request $request): View
    {
        // Arabic text lives on the verse itself; every other language is a translation row.
        $languages = Arr::except(config('app.languages'), 'ar');
        $chapters  = $this->quranChapterRepository->getOptions();
        $lang      = $request->string('lang')->value();
        $filters   = [
            'chapter_id' => $chapters->firstWhere('id', $request->integer('chapter_id'))?->id,
            'lang'       => isset($languages[$lang]) ? $lang : 'en',
            'search'     => $request->string('search')->trim()->value(),
            'status'     => $request->string('status')->value(),
        ];

        return view('cms.quran.chapter-verse', compact('chapters', 'languages', 'filters') + [
            // What the source can bring, with Arabic.
            'importLanguages' => Arr::only(config('app.languages'), array_keys($this->quranSource->editions())),
            'verses' => $this->quranVerseRepository->paginateForCms($filters, $this->perPage($request)),
            'stats'  => $this->quranVerseRepository->getStats($filters),
        ]);
    }

    public function import(ImportRequest $request): JsonResponse
    {
        $log = $this->importService->queue($request->validated('chapter_id'), Auth::id(), $request->validated('languages'));

        return response()->json(['status' => true, 'message' => 'Import started: ' . $log->title, 'log_id' => $log->id], 202);
    }

    public function update(StoreRequest $request, QuranVerse $quranVerse): JsonResponse
    {
        try {
            $this->quranVerseRepository->update($request->validated(), $quranVerse);
            return response()->json(['message' => 'Verse updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function status(QuranVerse $quranVerse): JsonResponse
    {
        try {
            $this->quranVerseRepository->status($quranVerse);
            return response()->json(['message' => 'Verse status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
