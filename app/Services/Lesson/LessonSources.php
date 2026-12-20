<?php
namespace App\Services\Lesson;

use App\Enums\HadithCollectionType;
use App\Models\HadithVerse;
use App\Models\QuranVerse;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Finds the verse or hadith that a lesson file names. The addresses are the same in every database, the ids are not.
 *
 * Quran:  {"at": "2:255-257", "words": "Ever-Living"}
 * Hadith: {"at": "sunnah/bukhari/2/100080", "words": "based on five"}   type / collection / book number / source key
 */
class LessonSources
{
    /** Their hadiths need no grading: both works hold only authentic ones. */
    private const SAHIH_COLLECTIONS = ['bukhari', 'muslim'];

    /** Lessons refer to the Quran, sunnah.com and our own files ("Other") only. Decided by the project owner. */
    public const HADITH_TYPES = [HadithCollectionType::SUNNAH, HadithCollectionType::OTHER];

    public static function addressOf(HadithVerse $hadith): string
    {
        $book = $hadith->book;

        return "{$book->collection->type->value}/{$book->collection->slug}/{$book->number}/{$hadith->source_key}";
    }

    /** @return array{0:int, 1:int, 2:?int}|null Chapter, first verse, last verse of a range */
    public function range(string $at): ?array
    {
        if (! preg_match('/^(\d{1,3}):(\d{1,3})(?:-(\d{1,3}))?$/', $at, $match)) {
            return null;
        }

        return [(int) $match[1], (int) $match[2], isset($match[3]) ? (int) $match[3] : null];
    }

    public function verses(string $at): Collection
    {
        [$chapter, $from, $to] = $this->range($at) ?? [0, 0, null];

        return QuranVerse::with(['translations', 'chapter.translations'])
            ->active()
            ->where('quran_chapter_id', $chapter)
            ->whereBetween('number_in_chapter', [$from, $to ?? $from])
            ->orderBy('number_in_chapter')
            ->get();
    }

    public function hadith(string $at): ?HadithVerse
    {
        $parts = explode('/', $at);

        if (count($parts) !== 4) {
            return null;
        }

        [$type, $collection, $book, $key] = $parts;

        return HadithVerse::with(['translations', 'book.collection'])
            ->active()
            ->where('source_key', $key)
            ->whereHas('book', fn($q) => $q->where('number', $book)
                    ->whereHas('collection', fn($q) => $q->where('type', $type)->where('slug', $collection)))
            ->first();
    }

    public function verseProblem(array $source): ?string
    {
        $at     = $source['at'] ?? '';
        $range  = $this->range($at);
        $verses = $range ? $this->verses($at) : collect();

        return match (true) {
            ! $range => "The verse \"{$at}\" is not written as 2:255 or 2:255-257.",
            $verses->count() !== ($range[2] ?? $range[1]) - $range[1] + 1 => "The verse {$at} is not in the database.",
            default => $this->wordsProblem($at, $source, $verses->map(fn($verse) => $this->english($verse))->implode(' ')),
        };
    }

    public function hadithProblem(array $source): ?string
    {
        $at = $source['at'] ?? '';

        if (! in_array(HadithCollectionType::tryFrom(explode('/', $at)[0]), self::HADITH_TYPES, true)) {
            return "The hadith {$at} is not from sunnah.com or Other.";
        }

        $hadith = $this->hadith($at);

        if (! $hadith) {
            return "The hadith {$at} is not in the database.";
        }

        $isGood = preg_match('/^(sahih|hasan)/i', (string) $hadith->status)
            || (! $hadith->status && in_array($hadith->book->collection->slug, self::SAHIH_COLLECTIONS, true));

        return $isGood
            ? $this->wordsProblem($at, $source, $this->english($hadith))
            : "The hadith {$at} is graded \"" . ($hadith->status ?: 'nothing') . '". Only Sahih and Hasan are used.';
    }

    /** A wrong number gives another text: the words show it. */
    private function wordsProblem(string $at, array $source, string $text): ?string
    {
        $words = $this->plain($source['words'] ?? '');

        return match (true) {
            mb_strlen($words) < 4 => "{$at} needs a few words of its English text in \"words\".",
            ! str_contains($this->plain($text), $words) => "\"{$source['words']}\" is not in the text of {$at}. Is the number right?",
            default => null,
        };
    }

    private function english($verse): string
    {
        return (string) $verse->translations->firstWhere('lang', 'en')?->text;
    }

    private function plain(string $text): string
    {
        return Str::squish(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower(Str::ascii($text))));
    }
}
