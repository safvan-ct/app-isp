<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\HadithChapterTranslation\StoreRequest;
use App\Models\HadithChapterTranslation;
use App\Repository\Hadith\HadithChapterInterface;
use App\Repository\Hadith\HadithChapterTranslationInterface;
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

class HadithChapterTranslationController extends Controller implements HasMiddleware
{
    public function __construct(
        protected HadithChapterInterface $hadithChapterRepository,
        protected HadithChapterTranslationInterface $hadithChapterTranslationRepository,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view hadith-chapter-translations'), only: ['index', 'dataTable']),
            new Middleware(PermissionMiddleware::using('store hadith-chapter-translation'), only: ['store']),
            new Middleware(PermissionMiddleware::using('update hadith-chapter-translation'), only: ['update']),
            new Middleware(PermissionMiddleware::using('active hadith-chapter-translation'), only: ['status']),
        ];
    }

    public function index(string | int $chapterId, ?string $translationId = null): View
    {
        $chapter = $this->hadithChapterRepository->find($chapterId);
        abort_if(! $chapter, 404);

        $translation  = $translationId ? $this->hadithChapterTranslationRepository->find($translationId) : null;
        $translations = $this->hadithChapterTranslationRepository->dataTable($chapterId)->get();

        return view('admin.hadith.chapter-translation', compact('chapter', 'translation', 'translations'));
    }

    public function dataTable(Request $request): JsonResponse
    {
        $query = $this->hadithChapterTranslationRepository->dataTable($request->chapter_id);

        return DataTables::of($query)->make(true);
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $redirect = to_route('admin.hadith-chapter-translations.index', [$request->hadith_chapter_id]);

        try {
            $this->hadithChapterTranslationRepository->store($request->validated() + ['created_by' => Auth::id()]);
            return $redirect->with('success', 'Chapter translation created successfully');
        } catch (Exception $e) {
            return $redirect->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(StoreRequest $request, HadithChapterTranslation $hadithChapterTranslation): RedirectResponse
    {
        try {
            $this->hadithChapterTranslationRepository->update($request->validated() + ['created_by' => Auth::id()], $hadithChapterTranslation);
            return to_route('admin.hadith-chapter-translations.index', [$request->hadith_chapter_id])
                ->with('success', 'Chapter translation updated successfully');
        } catch (Exception $e) {
            return to_route('admin.hadith-chapter-translations.index', [$request->hadith_chapter_id, $hadithChapterTranslation->id])
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function status(HadithChapterTranslation $hadithChapterTranslation): JsonResponse
    {
        try {
            $this->hadithChapterTranslationRepository->status($hadithChapterTranslation);
            return response()->json(['message' => 'Chapter translation status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
