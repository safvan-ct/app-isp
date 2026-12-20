<?php
namespace App\Enums;

/** How far one language of a lesson is. */
enum LmsLessonState: string {
    case ONLINE  = 'online';
    case REVIEW  = 'review';
    case MISSING = 'missing';

    public function label(): string
    {
        return match ($this) {
            self::ONLINE  => 'Online',
            self::REVIEW  => 'To review',
            self::MISSING => 'Not written',
        };
    }
}
