<?php
namespace App\Http\Controllers;

use App\Repository\Quran\QuranChapterInterface;
use App\Repository\Quran\QuranChapterTranslationInterface;
use App\Repository\Quran\QuranVerseInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuranFetchController extends Controller
{
    public function __construct(
        protected QuranChapterInterface $quranChapterRepository,
        protected QuranChapterTranslationInterface $quranChapterTranslationRepository,
        protected QuranVerseInterface $quranVerseRepository,
    ) {}

    public function fetchChapters(Request $request): JsonResponse
    {
        return response()->json($this->quranChapterTranslationRepository->getChapters($request->get('chapter_id')));
    }

    public function fetchVerses(Request $request): JsonResponse
    {
        return response()->json($this->quranVerseRepository->getVerses((int) $request->get('chapter_id'), $request->get('ayah_number')));
    }

    /**
     * @param  string  $slug    Quran chapter id (the route parameter name is historical)
     * @param  string  $number  Verse number or range, e.g. "5" or "5-8"
     */
    public function fetchReference(string $slug, string $number): JsonResponse
    {
        $chapter = $this->quranChapterRepository->find($slug);
        abort_if(! $chapter, 404);

        $numbers = array_map('intval', explode('-', $number));
        $verses  = $this->quranVerseRepository->getByNumberRange($chapter->id, $numbers[0], end($numbers));

        return response()->json(['html' => view('app.partials.quran', ['verses' => $verses])->render()]);
    }
}
