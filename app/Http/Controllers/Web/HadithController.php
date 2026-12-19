<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Repository\Hadith\HadithBookInterface;
use App\Repository\Hadith\HadithChapterInterface;
use App\Repository\Hadith\HadithVerseInterface;
use Illuminate\View\View;

class HadithController extends Controller
{
    public function __construct(
        protected HadithBookInterface $hadithBookRepository,
        protected HadithChapterInterface $hadithChapterRepository,
        protected HadithVerseInterface $hadithVerseRepository,
    ) {}

    public function hadith(): View
    {
        $books = $this->hadithBookRepository->getWithTranslations();

        return view('app.hadith-books', compact('books'));
    }

    public function hadithChapters(string $bookId, ?string $chapterId = null): View
    {
        $book = $this->hadithBookRepository->getWithChapters($bookId);
        abort_if(! $book, 404);

        $books  = $this->hadithBookRepository->getWithTranslations();
        $verses = $this->hadithVerseRepository->paginateByChapter((int) ($chapterId ?? $book->chapters->first()?->id), 3);

        return view('app.hadith-chapters', compact('book', 'verses', 'books'));
    }

    public function hadithChapterVerses(string $bookSlug, string $chapterId): View
    {
        $chapter = $this->hadithChapterRepository->getWithAll($chapterId);
        abort_if(! $chapter, 404);

        $books  = $this->hadithBookRepository->getWithTranslations();
        $verses = $this->hadithVerseRepository->paginateByChapter($chapter->id, 500);

        return view('app.hadith-verses', compact('chapter', 'verses', 'books'));
    }

    public function hadithVerseByNumber(string $bookId, string $verseNumber): View
    {
        $hadithVerse = $this->hadithVerseRepository->findByBookAndNumber($bookId, $verseNumber);
        abort_if(! $hadithVerse, 404);

        $chapter = $this->hadithChapterRepository->getWithAll($hadithVerse->hadith_chapter_id, $verseNumber);
        abort_if(! $chapter, 404);

        $books  = $this->hadithBookRepository->getWithTranslations();
        $verses = $this->hadithVerseRepository->paginateByChapter($chapter->id, 1, $verseNumber);

        return view('app.hadith-verses', compact('chapter', 'verses', 'books', 'verseNumber'));
    }
}
