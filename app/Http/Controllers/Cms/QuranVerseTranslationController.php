<?php
namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuranVerseTranslation\StoreRequest;
use App\Models\QuranVerseTranslation;
use App\Repository\Quran\QuranVerseInterface;
use App\Repository\Quran\QuranVerseTranslationInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;

class QuranVerseTranslationController extends Controller implements HasMiddleware
{
    public function __construct(
        protected QuranVerseInterface $quranVerseRepository,
        protected QuranVerseTranslationInterface $quranVerseTranslationRepository,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view quran-verse-translations'), only: ['index']),
            new Middleware(PermissionMiddleware::using('store quran-verse-translation'), only: ['store']),
            new Middleware(PermissionMiddleware::using('update quran-verse-translation'), only: ['update']),
            new Middleware(PermissionMiddleware::using('active quran-verse-translation'), only: ['status']),
        ];
    }

    public function index(int $verseId, ?int $translationId = null): View
    {
        $verse = $this->quranVerseRepository->find($verseId);
        abort_if(! $verse, 404);
        $verse->load('chapter.translations');

        $translations = $this->quranVerseTranslationRepository->getByVerse($verse->id);
        $translation  = $translations->firstWhere('id', $translationId);
        abort_if($translationId && ! $translation, 404);

        // Arabic is the text of the verse itself.
        $languages = Arr::except(config('app.languages'), ['ar', ...$translations->pluck('lang')]);

        return view('cms.quran.verse-translation', compact('verse', 'translation', 'translations', 'languages'));
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $redirect = to_route('cms.quran-verse-translations.index', [$request->quran_verse_id]);

        try {
            $this->quranVerseTranslationRepository->store($request->validated() + ['created_by' => Auth::id()]);
            return $redirect->with('success', 'Verse translation created successfully');
        } catch (Exception $e) {
            return $redirect->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(StoreRequest $request, QuranVerseTranslation $quranVerseTranslation): RedirectResponse
    {
        try {
            $this->quranVerseTranslationRepository->update($request->validated(), $quranVerseTranslation);
            return to_route('cms.quran-verse-translations.index', [$quranVerseTranslation->quran_verse_id])
                ->with('success', 'Verse translation updated successfully');
        } catch (Exception $e) {
            return to_route('cms.quran-verse-translations.index', [$quranVerseTranslation->quran_verse_id, $quranVerseTranslation->id])
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function status(QuranVerseTranslation $quranVerseTranslation): JsonResponse
    {
        try {
            $this->quranVerseTranslationRepository->status($quranVerseTranslation);
            return response()->json(['message' => 'Verse translation status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
