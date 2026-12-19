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

    /** The chapters of a book. A book without chapters shows its hadiths right away. */
    public function hadithChapters(string $bookId): View
    {
        $book = $this->hadithBookRepository->getWithChapters($bookId);
        abort_if(! $book, 404);

        $books = $this->hadithBookRepository->getWithTranslations();

        if ($book->chapters->isEmpty()) {
            return view('app.hadith-verses', compact('book', 'books') + [
                'chapter' => null,
                'verses'  => $this->hadithVerseRepository->paginateForWeb($book->id, 25),
            ]);
        }

        return view('app.hadith-chapters', compact('book', 'books'));
    }

    public function hadithChapterVerses(string $bookSlug, string $chapterId): View
    {
        $chapter = $this->hadithChapterRepository->getWithAll($chapterId);
        abort_if(! $chapter, 404);

        return view('app.hadith-verses', [
            'book'    => $chapter->book,
            'chapter' => $chapter,
            'books'   => $this->hadithBookRepository->getWithTranslations(),
            'verses'  => $this->hadithVerseRepository->paginateForWeb($chapter->hadith_book_id, 500, $chapter->id),
        ]);
    }

    public function hadithVerseByNumber(string $bookId, string $verseNumber): View
    {
        $book = $this->hadithBookRepository->getWithChapters($bookId);
        abort_if(! $book, 404);

        $verses = $this->hadithVerseRepository->paginateForWeb($book->id, 25, null, $verseNumber);
        abort_if($verses->isEmpty(), 404);

        // Numbers such as "8 a" and "8 b" can be in different chapters: name one only when it is the same for all.
        $chapterIds = $verses->pluck('hadith_chapter_id')->unique();

        return view('app.hadith-verses', compact('book', 'verses', 'verseNumber') + [
            'chapter' => $chapterIds->count() === 1 ? $book->chapters->firstWhere('id', $chapterIds->first()) : null,
            'books'   => $this->hadithBookRepository->getWithTranslations(),
        ]);
    }
}
