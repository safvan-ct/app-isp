<?php
namespace App\Enums;

/** Why /api/v1 refused a call. */
enum ApiRefusalReason: string {
    case WEBSITE = 'website';
    case MINUTE  = 'minute';
    case DAY     = 'day';
    case TEXTS   = 'texts';
    case BLOCKED = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::WEBSITE => 'Not from the website',
            self::MINUTE  => 'Too many calls in a minute',
            self::DAY     => 'Too many calls in a day',
            self::TEXTS   => 'Too many hadiths and verses in a day',
            self::BLOCKED => 'Blocked',
        };
    }

    /** Bootstrap colour name. */
    public function color(): string
    {
        return match ($this) {
            self::MINUTE, self::BLOCKED => 'secondary',
            self::WEBSITE               => 'warning',
            self::DAY, self::TEXTS      => 'danger',
        };
    }
}
