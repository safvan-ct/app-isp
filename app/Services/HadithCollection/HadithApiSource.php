<?php
namespace App\Services\HadithCollection;

use App\Models\HadithCollection;
use App\Services\ApiService;
use Illuminate\Support\Collection;
use RuntimeException;

/** https://hadithapi.com (that site calls a collection a "book", and a book a "chapter") */
class HadithApiSource implements CollectionSource
{
    public function __construct(protected ApiService $apiService)
    {}

    public function collections(): array
    {
        return array_map(function (array $book) {
            $name  = trim($book['bookName'] ?? $book['bookSlug']);
            $count = (int) ($book['hadiths_count'] ?? 0);

            return [
                'slug'             => $book['bookSlug'],
                'name'             => $name,
                'writer'           => $book['writerName'] ?? null,
                'has_books'        => (int) ($book['chapters_count'] ?? 0) > 0,
                'has_chapters'     => false,
                'total_hadith'     => $count,
                'available_hadith' => $count,
                'translations'     => ['en' => ['name' => $name]],
            ];
        }, $this->get('books')['books'] ?? []);
    }

    public function books(HadithCollection $collection): array
    {
        return array_map(fn(array $chapter) => [
            'number'       => (string) $chapter['chapterNumber'],
            'hadith_start' => null,
            'hadith_end'   => null,
            'hadith_count' => null,
            'names'        => [
                'en' => $chapter['chapterEnglish'] ?? null,
                'ar' => $chapter['chapterArabic'] ?? null,
            ],
        ], $this->get('chapter', $collection->slug)['chapters'] ?? []);
    }

    /** This source has nothing between a book and its hadiths. */
    public function chapters(HadithCollection $collection, Collection $books): array
    {
        return [];
    }

    /** @param string $endpoint Key in config('services.hadith') */
    private function get(string $endpoint, string $slug = ''): array
    {
        $apiKey = config('services.hadith.api_key');

        if (empty($apiKey)) {
            throw new RuntimeException('HADITH_API_KEY is missing in the .env file.');
        }

        $url      = str_replace(['{api_key}', '{book_slug}'], [$apiKey, rawurlencode($slug)], config("services.hadith.{$endpoint}"));
        $response = $this->apiService->get($url);

        if ($response['status'] !== 200) {
            throw new RuntimeException("hadithapi.com did not answer correctly (status {$response['status']}).");
        }

        return $response['result'] ?? [];
    }
}
