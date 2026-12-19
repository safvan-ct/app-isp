<?php
namespace App\Services\Quran;

use App\Services\ApiService;
use RuntimeException;

/** Reads the Quran from api.alquran.cloud. What it throws as RuntimeException is a text for staff. */
class QuranSource
{
    /** The words of the Bismillah without vowel signs. */
    private const BISMILLAH = ['بسم', 'الله', 'الرحمن', 'الرحيم'];

    public function __construct(protected ApiService $apiService)
    {}

    /** @return array<int, array{number:int, arabic:string, english:string, meaning:?string, revelation:string, verses:int}> */
    public function chapters(): array
    {
        $chapters = [];

        foreach ($this->data($this->apiService->get($this->url('surah'))) as $row) {
            if (empty($row['number']) || empty($row['name']) || empty($row['englishName']) || empty($row['numberOfAyahs'])) {
                throw new RuntimeException('alquran.cloud sent a chapter without number, name or verse count.');
            }

            $chapters[] = [
                'number'     => (int) $row['number'],
                'arabic'     => trim(str_replace('سُورَةُ', '', $row['name'])),
                'english'    => $row['englishName'],
                'meaning'    => $row['englishNameTranslation'] ?? null,
                'revelation' => $row['revelationType'],
                'verses'     => (int) $row['numberOfAyahs'],
            ];
        }

        return $chapters;
    }

    /**
     * The verses of several chapters, requested at the same time. Each answer has every chosen language, and always Arabic.
     *
     * @param  array<int, int>  $verseCounts  Number of verses by chapter number
     * @param  string[]|null  $languages  Null = all
     * @return array<int, array<int, array>|RuntimeException> By chapter number, then by verse number
     */
    public function verses(array $verseCounts, ?array $languages = null): array
    {
        $chosen   = array_filter($this->editions(), fn(string $lang) => $lang === 'ar' || ! $languages || in_array($lang, $languages, true), ARRAY_FILTER_USE_KEY);
        $editions = implode(',', $chosen);
        $urls     = [];

        foreach (array_keys($verseCounts) as $chapter) {
            $urls[$chapter] = $this->url("surah/{$chapter}/editions/{$editions}");
        }

        $verses = [];

        foreach ($this->apiService->getMany($urls) as $chapter => $response) {
            try {
                $verses[$chapter] = $this->combine($chapter, $verseCounts[$chapter], $this->data($response), $chosen);
            } catch (RuntimeException $e) {
                $verses[$chapter] = $e;
            }
        }

        return $verses;
    }

    /** @return array<string, string> Edition by language, with Arabic */
    public function editions(): array
    {
        return array_filter(config('services.quran.editions'));
    }

    /** One row per verse, with the Arabic text and the translations by language. */
    private function combine(int $chapter, int $count, array $answers, array $editions): array
    {
        $texts = [];
        foreach ($answers as $answer) {
            $texts[$answer['edition']['identifier'] ?? ''] = array_column($answer['ayahs'] ?? [], null, 'numberInSurah');
        }

        $arabic = $texts[$editions['ar']] ?? [];

        if (array_keys($arabic) !== range(1, $count)) {
            throw new RuntimeException('alquran.cloud sent ' . count($arabic) . " Arabic verses instead of {$count}.");
        }

        unset($editions['ar']);
        $verses = [];

        foreach ($arabic as $number => $ayah) {
            $verses[$number] = [
                'id'           => $ayah['number'],
                'text'         => $this->arabicText($ayah['text'], $chapter, $number),
                'juz'          => $ayah['juz'],
                'manzil'       => $ayah['manzil'],
                'ruku'         => $ayah['ruku'] ?? null,
                'hizb_quarter' => $ayah['hizbQuarter'] ?? null,
                'sajda'        => match (true) {
                    empty($ayah['sajda'])             => 0,
                    ! empty($ayah['sajda']['obligatory']) => 2,
                    default                           => 1,
                },
                'translations' => array_filter(array_map(fn(string $edition) => trim($texts[$edition][$number]['text'] ?? ''), $editions)),
            ];
        }

        return $verses;
    }

    /**
     * The source puts the Bismillah before verse 1 of every chapter but 9. Only in chapter 1 it is a verse itself.
     *
     * It is written with different vowel signs (chapters 95 and 97), so the words are compared without them.
     */
    private function arabicText(string $text, int $chapter, int $number): string
    {
        $text = trim($text, " \n\r\t\u{FEFF}");

        if ($number !== 1 || $chapter === 1) {
            return $text;
        }

        $words = preg_split('/\s+/u', $text, 5);
        $plain = str_replace('ٱ', 'ا', preg_replace('/[\p{Mn}ـ]/u', '', array_slice($words, 0, 4)));

        return isset($words[4]) && $plain === self::BISMILLAH ? $words[4] : $text;
    }

    private function data(array $response): array
    {
        if ($response['status'] !== 200) {
            throw new RuntimeException("alquran.cloud did not answer correctly (status {$response['status']}).");
        }

        $data = $response['result']['data'] ?? null;

        return is_array($data) && $data ? $data : throw new RuntimeException('alquran.cloud sent an empty answer.');
    }

    private function url(string $path): string
    {
        return rtrim(config('services.quran.url'), '/') . '/' . $path;
    }
}
