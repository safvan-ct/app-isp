<?php
namespace App\Http\Controllers;

use App\Repository\Hadith\HadithBookInterface;
use App\Repository\Hadith\HadithBookTranslationInterface;
use App\Repository\Hadith\HadithChapterInterface;
use App\Repository\Hadith\HadithVerseInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HadithFetchController extends Controller
{
    public function __construct(
        protected HadithBookInterface $hadithBookRepository,
        protected HadithBookTranslationInterface $hadithBookTranslationRepository,
        protected HadithChapterInterface $hadithChapterRepository,
        protected HadithVerseInterface $hadithVerseRepository,
    ) {}

    public function fetchBooks(Request $request): JsonResponse
    {
        return response()->json($this->hadithBookTranslationRepository->getBooks($request->get('name')));
    }

    public function fetchChapters(Request $request): JsonResponse
    {
        return response()->json($this->hadithChapterRepository->getChapters($request->get('hadith_book_id'), $request->get('name')));
    }

    public function fetchVerses(Request $request): JsonResponse
    {
        return response()->json($this->hadithVerseRepository->getVersesByChapter($request->get('hadith_chapter_id'), $request->get('search')));
    }

    public function fetchReference(string $slug, string $number): JsonResponse
    {
        $book = $this->hadithBookRepository->findBySlug($slug);
        abort_if(! $book, 404);

        $verses = $this->hadithVerseRepository->getReference($book->id, $number);

        return response()->json(['html' => view('app.partials.hadith', ['verses' => $verses])->render()]);
    }
}
