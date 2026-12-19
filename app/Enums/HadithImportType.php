<?php
namespace App\Enums;

/** What a hadith import brings in. */
enum HadithImportType: string {
    case COLLECTIONS = 'collections';
    case BOOKS       = 'books';
    case VERSES      = 'verses';

    public function label(): string
    {
        return match ($this) {
            self::COLLECTIONS => 'Collections',
            self::BOOKS       => 'Books',
            self::VERSES      => 'Hadiths',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::COLLECTIONS => 'ti-folders',
            self::BOOKS       => 'ti-book',
            self::VERSES      => 'ti-notes',
        };
    }

    /** What total_parts, done_parts and failed_parts count. Null when the import is done in one go. */
    public function unit(): ?string
    {
        return match ($this) {
            self::COLLECTIONS => null,
            self::BOOKS       => 'collections',
            self::VERSES      => 'pages',
        };
    }
}
