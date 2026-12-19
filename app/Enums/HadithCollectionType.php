<?php
namespace App\Enums;

/** Where a hadith collection was imported from. */
enum HadithCollectionType: string {
    case SUNNAH = 'sunnah';
    case HADITH = 'hadith';
    case OTHER  = 'other';

    public function label(): string
    {
        return match ($this) {
            self::SUNNAH => 'Sunnah',
            self::HADITH => 'Hadith',
            self::OTHER  => 'Other',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SUNNAH => 'Collections from sunnah.com',
            self::HADITH => 'Collections from hadithapi.com',
            self::OTHER  => 'JSON files stored in this project',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
