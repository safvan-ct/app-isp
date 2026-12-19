<?php
namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\HadithVerseTranslation\StoreRequest;
use App\Models\HadithVerseTranslation;
use App\Repository\Hadith\HadithVerseInterface;
use App\Repository\Hadith\HadithVerseTranslationInterface;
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

class HadithVerseTranslationController extends Controller implements HasMiddleware
{
    public function __construct(
        protected HadithVerseInterface $hadithVerseRepository,
        protected HadithVerseTranslationInterface $hadithVerseTranslationRepository,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view hadith-verse-translations'), only: ['index', 'dataTable']),
            new Middleware(PermissionMiddleware::using('store hadith-verse-translation'), only: ['store']),
            new Middleware(PermissionMiddleware::using('update hadith-verse-translation'), only: ['update']),
            new Middleware(PermissionMiddleware::using('active hadith-verse-translation'), only: ['status']),
        ];
    }

    public function index(string | int $verseId, ?string $translationId = null): View
    {
        $verse = $this->hadithVerseRepository->find($verseId);
        abort_if(! $verse, 404);
        $verse->load(['chapter:id,hadith_book_id,chapter_number,name', 'book:id,hadith_collection_id,name,slug', 'book.collection:id,name']);

        $translation  = $translationId ? $this->hadithVerseTranslationRepository->find($translationId) : null;
        $translations = $this->hadithVerseTranslationRepository->dataTable($verseId)->get();

        return view('cms.hadith.verse-translations', compact('verse', 'translation', 'translations'));
    }

    public function dataTable(Request $request): JsonResponse
    {
        $query = $this->hadithVerseTranslationRepository->dataTable($request->verse_id);

        return DataTables::of($query)->make(true);
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $redirect = to_route('cms.hadith-verse-translations.index', [$request->hadith_verse_id]);

        try {
            $this->hadithVerseTranslationRepository->store($request->validated() + ['created_by' => Auth::id()]);
            return $redirect->with('success', 'Verse translation created successfully');
        } catch (Exception $e) {
            return $redirect->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(StoreRequest $request, HadithVerseTranslation $hadithVerseTranslation): RedirectResponse
    {
        try {
            $this->hadithVerseTranslationRepository->update($request->validated() + ['created_by' => Auth::id()], $hadithVerseTranslation);
            return to_route('cms.hadith-verse-translations.index', [$request->hadith_verse_id])
                ->with('success', 'Verse translation updated successfully');
        } catch (Exception $e) {
            return to_route('cms.hadith-verse-translations.index', [$request->hadith_verse_id, $hadithVerseTranslation->id])
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function status(HadithVerseTranslation $hadithVerseTranslation): JsonResponse
    {
        try {
            $this->hadithVerseTranslationRepository->status($hadithVerseTranslation);
            return response()->json(['message' => 'Verse translation status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
