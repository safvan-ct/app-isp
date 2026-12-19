<?php
namespace App\Enums;

/** What a hadith import brings in. */
enum HadithImportType: string {
    case COLLECTIONS = 'collections';
    case BOOKS       = 'books';
    case CHAPTERS    = 'chapters';
    case VERSES      = 'verses';

    public function label(): string
    {
        return match ($this) {
            self::COLLECTIONS => 'Collections',
            self::BOOKS       => 'Books',
            self::CHAPTERS    => 'Chapters',
            self::VERSES      => 'Hadiths',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::COLLECTIONS => 'ti-folders',
            self::BOOKS       => 'ti-book',
            self::CHAPTERS    => 'ti-layout-list',
            self::VERSES      => 'ti-notes',
        };
    }

    /** What total_parts, done_parts and failed_parts count. Null when the import is done in one go. */
    public function unit(): ?string
    {
        return match ($this) {
            self::COLLECTIONS => null,
            self::BOOKS       => 'collections',
            self::CHAPTERS    => 'books',
            self::VERSES      => 'books',
        };
    }
}
