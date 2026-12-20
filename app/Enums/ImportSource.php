<?php
namespace App\Enums;

/** Where an import gets its data. The hadith sources have the same values as HadithCollectionType. */
enum ImportSource: string {
    case SUNNAH  = 'sunnah';
    case HADITH  = 'hadith';
    case OTHER   = 'other';
    case ALQURAN = 'alquran';
    case FILES   = 'files'; // database/courses

    public static function ofCollections(HadithCollectionType $type): self
    {
        return self::from($type->value);
    }

    /** Only for hadith imports. */
    public function collectionType(): HadithCollectionType
    {
        return HadithCollectionType::from($this->value);
    }

    public function label(): string
    {
        return match ($this) {
            self::ALQURAN => 'alquran.cloud',
            self::FILES   => 'Lesson files',
            default       => $this->collectionType()->label(),
        };
    }
}
