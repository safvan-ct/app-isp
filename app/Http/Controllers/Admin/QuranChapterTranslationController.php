<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuranChapterTranslation\StoreRequest;
use App\Models\QuranChapterTranslation;
use App\Repository\Quran\QuranChapterInterface;
use App\Repository\Quran\QuranChapterTranslationInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Yajra\DataTables\Facades\DataTables;

class QuranChapterTranslationController extends Controller implements HasMiddleware
{
    public function __construct(
        protected QuranChapterInterface $quranChapterRepository,
        protected QuranChapterTranslationInterface $quranChapterTranslationRepository,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view quran-chapter-translations'), only: ['index', 'dataTable']),
            new Middleware(PermissionMiddleware::using('store quran-chapter-translation'), only: ['store']),
            new Middleware(PermissionMiddleware::using('update quran-chapter-translation'), only: ['update']),
            new Middleware(PermissionMiddleware::using('active quran-chapter-translation'), only: ['status']),
        ];
    }

    public function index(string | int $chapterId, ?string $translationId = null): View
    {
        $chapter = $this->quranChapterRepository->find($chapterId);
        abort_if(! $chapter, 404);

        $translation = $translationId ? $this->quranChapterTranslationRepository->find($translationId) : null;

        return view('admin.quran.chapter-translation', compact('chapter', 'translation'));
    }

    public function dataTable(Request $request): JsonResponse
    {
        $query = $this->quranChapterTranslationRepository->dataTable($request->chapter_id);

        return DataTables::of($query)->make(true);
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $redirect = to_route('admin.quran-chapter-translations.index', [$request->quran_chapter_id]);

        try {
            $this->quranChapterTranslationRepository->store($request->validated() + ['created_by' => Auth::id()]);
            return $redirect->with('success', 'Chapter translation created successfully');
        } catch (Exception $e) {
            return $redirect->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(StoreRequest $request, QuranChapterTranslation $quranChapterTranslation): RedirectResponse
    {
        try {
            $this->quranChapterTranslationRepository->update($request->validated() + ['created_by' => Auth::id()], $quranChapterTranslation);
            return to_route('admin.quran-chapter-translations.index', [$request->quran_chapter_id])
                ->with('success', 'Chapter translation updated successfully');
        } catch (Exception $e) {
            return to_route('admin.quran-chapter-translations.index', [$request->quran_chapter_id, $quranChapterTranslation->id])
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function status(QuranChapterTranslation $quranChapterTranslation): JsonResponse
    {
        try {
            $this->quranChapterTranslationRepository->status($quranChapterTranslation);
            return response()->json(['message' => 'Chapter translation status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
