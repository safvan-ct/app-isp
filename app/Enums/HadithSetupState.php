<?php
namespace App\Enums;

use App\Models\HadithBook;
use App\Models\HadithCollection;

/** What staff still have to import for a collection or a book. Shown as "Next step" in the CMS. */
enum HadithSetupState: string {
    case NEEDS_BOOKS    = 'needs_books';
    case NEEDS_CHAPTERS = 'needs_chapters';
    case DONE           = 'done';
    case NO_BOOKS       = 'no_books';
    case NO_CHAPTERS    = 'no_chapters';
    case NOT_AVAILABLE  = 'not_available';

    /**
     * @param HadithCollection $collection With books_count and books_with_chapters_count
     * @param bool $booksFinished    Its books import ran without errors, so "no books" is the final answer
     * @param bool $chaptersFinished The same for the chapters of its books
     */
    public static function ofCollection(HadithCollection $collection, bool $booksFinished, bool $chaptersFinished): self
    {
        if ($collection->books_count > 0) {
            $complete = ! $collection->has_chapters || $chaptersFinished
                || $collection->books_with_chapters_count >= $collection->books_count;

            return $complete ? self::DONE : self::NEEDS_CHAPTERS;
        }

        return match (true) {
            ! $collection->has_books || $booksFinished => self::NO_BOOKS,
            ! $collection->available_hadith            => self::NOT_AVAILABLE,
            default                                    => self::NEEDS_BOOKS,
        };
    }

    public static function ofBook(HadithBook $book, HadithCollection $collection, bool $chaptersFinished): self
    {
        return match (true) {
            $book->chapter_count > 0                           => self::DONE,
            ! $collection->has_chapters || $chaptersFinished => self::NO_CHAPTERS,
            default                                            => self::NEEDS_CHAPTERS,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::NEEDS_BOOKS    => 'Import books',
            self::NEEDS_CHAPTERS => 'Import chapters',
            self::DONE           => 'Done',
            self::NO_BOOKS       => 'Has no books',
            self::NO_CHAPTERS    => 'Has no chapters',
            self::NOT_AVAILABLE  => 'Not at the source yet',
        };
    }

    /** True when the next step is an import. */
    public function isWaiting(): bool
    {
        return $this === self::NEEDS_BOOKS || $this === self::NEEDS_CHAPTERS;
    }

    /** Value of the "import status" filter. Everything the source does not have is "nothing". */
    public function filter(): string
    {
        return $this->isWaiting() || $this === self::DONE ? $this->value : 'nothing';
    }
}
