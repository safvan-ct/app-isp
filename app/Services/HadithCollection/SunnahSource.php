<?php
namespace App\Services\HadithCollection;

use App\Services\ApiService;
use RuntimeException;

/** https://api.sunnah.com/v1/collections */
class SunnahSource implements CollectionSource
{
    private const PER_PAGE = 50;

    public function __construct(protected ApiService $apiService)
    {}

    public function collections(): array
    {
        $apiKey = config('services.sunnah.api_key');

        if (empty($apiKey)) {
            throw new RuntimeException('SUNNAH_API_KEY is missing in the .env file.');
        }

        $rows = [];
        $page = 1;

        do {
            $url      = config('services.sunnah.url') . '/collections?limit=' . self::PER_PAGE . "&page={$page}";
            $response = $this->apiService->get($url, ['X-API-Key' => $apiKey]);

            if ($response['status'] !== 200) {
                throw new RuntimeException("sunnah.com did not answer correctly (status {$response['status']}).");
            }

            foreach ($response['result']['data'] ?? [] as $item) {
                $rows[] = $this->toRow($item);
            }

            $next = (int) ($response['result']['next'] ?? 0);
            $more = $next > $page;
            $page = $next;
        } while ($more);

        return $rows;
    }

    private function toRow(array $item): array
    {
        $texts = collect($item['collection'] ?? [])->keyBy('lang');
        $intro = $this->plainText($texts['en']['shortIntro'] ?? null);

        return [
            'slug'             => $item['name'],
            'name'             => trim($texts['en']['title'] ?? $item['name']),
            'writer'           => null,
            'has_books'        => ($item['hasBooks'] ?? null) === 'yes',
            'has_chapters'     => ($item['hasChapters'] ?? null) === 'yes',
            'total_hadith'     => (int) ($item['totalHadith'] ?? 0),
            'available_hadith' => (int) ($item['totalAvailableHadith'] ?? 0),
            'translations'     => $texts->map(function (array $text, string $lang) use ($intro) {
                $description = $this->plainText($text['shortIntro'] ?? null);

                return [
                    'name'        => trim($text['title'] ?? ''),
                    // The API repeats the English text for Arabic: do not store that as a translation.
                    'description' => $lang !== 'en' && $description === $intro ? null : $description,
                ];
            })->all(),
        ];
    }

    private function plainText(?string $html): ?string
    {
        $text = preg_replace('/<br\s*\/?>/i', "\n", str_replace("\r", '', (string) $html));
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace('/\n{3,}/', "\n\n", $text)) ?: null;
    }
}
