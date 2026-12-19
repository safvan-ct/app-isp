<?php
namespace App\Services\HadithCollection;

use App\Services\ApiService;
use RuntimeException;

/** https://hadithapi.com/api/books (that site calls a collection a "book") */
class HadithApiSource implements CollectionSource
{
    public function __construct(protected ApiService $apiService)
    {}

    public function collections(): array
    {
        $apiKey = config('services.hadith.api_key');

        if (empty($apiKey)) {
            throw new RuntimeException('HADITH_API_KEY is missing in the .env file.');
        }

        $response = $this->apiService->get(str_replace('{api_key}', $apiKey, config('services.hadith.books')));

        if ($response['status'] !== 200) {
            throw new RuntimeException("hadithapi.com did not answer correctly (status {$response['status']}).");
        }

        return array_map(function (array $book) {
            $name  = trim($book['bookName'] ?? $book['bookSlug']);
            $count = (int) ($book['hadiths_count'] ?? 0);

            return [
                'slug'             => $book['bookSlug'],
                'name'             => $name,
                'writer'           => $book['writerName'] ?? null,
                'has_books'        => false,
                'has_chapters'     => (int) ($book['chapters_count'] ?? 0) > 0,
                'total_hadith'     => $count,
                'available_hadith' => $count,
                'translations'     => ['en' => ['name' => $name]],
            ];
        }, $response['result']['books'] ?? []);
    }
}
