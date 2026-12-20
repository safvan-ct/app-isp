<?php
namespace App\Enums;

/** What an import brings in. The hadith types came first, so their values have no prefix. */
enum ImportType: string {
    case QURAN_CHAPTERS = 'quran_chapters';
    case QURAN_VERSES   = 'quran_verses';
    case COLLECTIONS    = 'collections';
    case BOOKS          = 'books';
    case CHAPTERS       = 'chapters';
    case VERSES         = 'verses';
    case LESSONS        = 'lessons';

    public function label(): string
    {
        return match ($this) {
            self::QURAN_CHAPTERS => 'Quran chapters',
            self::QURAN_VERSES   => 'Quran verses',
            self::COLLECTIONS    => 'Hadith collections',
            self::BOOKS          => 'Hadith books',
            self::CHAPTERS       => 'Hadith chapters',
            self::VERSES         => 'Hadiths',
            self::LESSONS        => 'Lessons',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::QURAN_CHAPTERS, self::CHAPTERS => 'ti-layout-list',
            self::QURAN_VERSES, self::VERSES     => 'ti-notes',
            self::COLLECTIONS                    => 'ti-folders',
            self::BOOKS                          => 'ti-book',
            self::LESSONS                        => 'ti-school',
        };
    }

    /** What total_parts, done_parts and failed_parts count. Null when the import is done in one go. */
    public function unit(): ?string
    {
        return match ($this) {
            self::QURAN_CHAPTERS, self::COLLECTIONS => null,
            self::QURAN_VERSES, self::LESSONS       => 'chapters',
            self::BOOKS                             => 'collections',
            self::CHAPTERS, self::VERSES            => 'books',
        };
    }

    public function isQuran(): bool
    {
        return in_array($this, [self::QURAN_CHAPTERS, self::QURAN_VERSES], true);
    }
}
