<?php
namespace App\Services\Lms;

/**
 * The sources that the notes of a lesson name in brackets after a rule: "(Quran 5:6)", "(al-Bukhari 135; Muslim 226)",
 * in Malayalam "(ഖുർആൻ 5:6)", "(ബുഖാരി 135)". Brackets that do not start with one of these names are ordinary text.
 */
class LmsCitations
{
    public const QURAN = ['Quran', 'ഖുർആൻ'];

    /** Slug of the collection on sunnah.com => its names in the notes (English, Malayalam) */
    public const HADITH = [
        'bukhari'        => ['al-Bukhari', 'ബുഖാരി'],
        'muslim'         => ['Muslim', 'മുസ്ലിം'],
        'abudawud'       => ['Abu Dawud', 'അബൂദാവൂദ്'],
        'tirmidhi'       => ['at-Tirmidhi', 'തിർമിദി'],
        'nasai'          => ["an-Nasa'i", 'നസാഈ'],
        'ibnmajah'       => ['Ibn Majah', 'ഇബ്നുമാജ'],
        'malik'          => ['Malik', 'മാലിക്'],
        'ahmad'          => ['Ahmad', 'അഹ്മദ്'],
        'adab'           => ['al-Adab al-Mufrad', 'അദബുൽ മുഫ്റദ്'],
        'riyadussalihin' => ['Riyad as-Salihin', 'രിയാദുസ്സ്വാലിഹീൻ'],
    ];

    /**
     * The citations in a text, as keys that are the same in every language: "quran:5:6-7", "hadith:bukhari:135".
     *
     * @return array<string, string> key => the citation as written
     */
    public static function find(string $html): array
    {
        $text  = self::plain(strip_tags($html));
        $names = [];
        foreach (self::HADITH as $slug => $both) {
            foreach ($both as $name) {
                $names[self::plain($name)] = $slug;
            }
        }
        uksort($names, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a)); // "Muslim" must not take "Muslim ..." of a longer name

        $found = [];
        preg_match_all('/\(([^()]+)\)/u', $text, $brackets);

        foreach ($brackets[1] as $inside) {
            foreach (array_map('trim', explode(';', $inside)) as $part) {
                if ($key = self::key($part, $names)) {
                    $found[$key] = $part;
                }
            }
        }

        return $found;
    }

    /** A hadith number as a key: "234 a" and "234a" are the same */
    public static function number(string $number): string
    {
        return mb_strtolower(preg_replace('/\s+/u', '', $number));
    }

    private static function key(string $part, array $names): ?string
    {
        $quran = implode('|', array_map(fn($name) => preg_quote(self::plain($name), '/'), self::QURAN));
        if (preg_match("/^(?:{$quran})\s+(\d{1,3}):(\d{1,3})(?:-(\d{1,3}))?$/u", $part, $m)) {
            return "quran:{$m[1]}:{$m[2]}" . (isset($m[3]) ? "-{$m[3]}" : '');
        }

        foreach ($names as $name => $slug) {
            if (preg_match('/^' . preg_quote($name, '/') . '\s+(\S.*)$/u', $part, $m)) {
                return "hadith:{$slug}:" . self::number($m[1]);
            }
        }

        return null;
    }

    /** Without the invisible joiners of Malayalam and with a plain apostrophe, so both spellings match */
    private static function plain(string $text): string
    {
        return str_replace(["\u{200C}", "\u{200D}", '’', '‘'], ['', '', "'", "'"], $text);
    }
}
