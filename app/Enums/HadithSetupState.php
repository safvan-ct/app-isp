<?php
namespace App\Enums;

use App\Models\HadithBook;
use App\Models\HadithCollection;

/** What staff still have to import for a collection or a book. Shown as "Next step" in the CMS. */
enum HadithSetupState: string {
    case NEEDS_BOOKS    = 'needs_books';
    case NEEDS_CHAPTERS = 'needs_chapters';
    case NEEDS_HADITHS  = 'needs_hadiths';
    case DONE           = 'done';
    case NO_BOOKS       = 'no_books';
    case NOT_AVAILABLE  = 'not_available';

    /**
     * The flags mean: that import ran for the whole collection without errors, so what is still missing does not
     * exist at the source.
     *
     * @param HadithCollection $collection With books_count, books_with_chapters_count and books_with_hadiths_count
     */
    public static function ofCollection(HadithCollection $collection, bool $booksFinished, bool $chaptersFinished, bool $hadithsFinished): self
    {
        $books = (int) $collection->books_count;

        return match (true) {
            $books === 0 && (! $collection->has_books || $booksFinished) => self::NO_BOOKS,
            $books === 0 && ! $collection->available_hadith              => self::NOT_AVAILABLE,
            $books === 0                                                 => self::NEEDS_BOOKS,
            // Chapters first: a hadith is linked to its chapter when it is imported.
            $collection->has_chapters && ! $chaptersFinished && $collection->books_with_chapters_count < $books => self::NEEDS_CHAPTERS,
            ! $hadithsFinished && $collection->books_with_hadiths_count < $books                                => self::NEEDS_HADITHS,
            default                                                                                             => self::DONE,
        };
    }

    /** @param HadithBook $book With verses_count */
    public static function ofBook(HadithBook $book, HadithCollection $collection, bool $chaptersFinished, bool $hadithsFinished): self
    {
        return match (true) {
            $collection->has_chapters && ! $chaptersFinished && ! $book->chapter_count => self::NEEDS_CHAPTERS,
            ! $hadithsFinished && ! $book->verses_count                                => self::NEEDS_HADITHS,
            default                                                                    => self::DONE,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::NEEDS_BOOKS    => 'Import books',
            self::NEEDS_CHAPTERS => 'Import chapters',
            self::NEEDS_HADITHS  => 'Import hadiths',
            self::DONE           => 'Done',
            self::NO_BOOKS       => 'Has no books',
            self::NOT_AVAILABLE  => 'Not at the source yet',
        };
    }

    /** Screen where the next step is done. */
    public function route(): string
    {
        return match ($this) {
            self::NEEDS_CHAPTERS => 'cms.hadith-chapters.index',
            self::NEEDS_HADITHS  => 'cms.hadith-verses.index',
            default              => 'cms.hadith-books.index',
        };
    }

    /** Permission for the import that is the next step. */
    public function permission(): string
    {
        return match ($this) {
            self::NEEDS_CHAPTERS => 'update hadith-chapter',
            self::NEEDS_HADITHS  => 'update hadith-verse',
            default              => 'update hadith-book',
        };
    }

    /** True when the next step is an import. */
    public function isWaiting(): bool
    {
        return in_array($this, [self::NEEDS_BOOKS, self::NEEDS_CHAPTERS, self::NEEDS_HADITHS], true);
    }

    /** Value of the "import status" filter. Everything the source does not have is "nothing". */
    public function filter(): string
    {
        return $this->isWaiting() || $this === self::DONE ? $this->value : 'nothing';
    }
}
