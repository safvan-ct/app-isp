<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuranVerse\StoreRequest;
use App\Models\QuranVerse;
use App\Repository\Quran\QuranChapterInterface;
use App\Repository\Quran\QuranVerseInterface;
use App\Repository\Quran\QuranVerseTranslationInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Yajra\DataTables\Facades\DataTables;

class QuranVerseController extends Controller implements HasMiddleware
{
    public function __construct(
        protected QuranVerseInterface $quranVerseRepository,
        protected QuranChapterInterface $quranChapterRepository,
        protected QuranVerseTranslationInterface $quranVerseTranslationRepository,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view quran-verses'), only: ['index', 'dataTable']),
            new Middleware(PermissionMiddleware::using('update quran-verse'), only: ['update']),
            new Middleware(PermissionMiddleware::using('active quran-verse'), only: ['status']),
        ];
    }

    public function index(): View
    {
        $chapters = $this->quranChapterRepository->getAll();

        return view('admin.quran.chapter-verse', compact('chapters'));
    }

    /** Arabic text lives on the verse itself; every other language is a translation row. */
    public function dataTable(Request $request): JsonResponse
    {
        $query = $request->lang == 'ar'
            ? $this->quranVerseRepository->dataTable($request->chapter_id)
            : $this->quranVerseTranslationRepository->dataTable($request->chapter_id, $request->lang);

        return DataTables::of($query)->make(true);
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
