<?php
namespace App\Services\HadithCollection;

use App\Models\HadithBook;
use App\Models\HadithCollection;
use App\Services\ApiService;
use Illuminate\Support\Collection;
use RuntimeException;
use Throwable;

/** https://hadithapi.com (that site calls a collection a "book", and a book a "chapter") */
class HadithApiSource implements CollectionSource
{
    /** From 250 on, the API falls back to 25 without saying so. */
    private const HADITHS_PER_PAGE = 200;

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

    public function hadiths(HadithCollection $collection, Collection $books): array
    {
        $url = fn(HadithBook $book, int $page) => $this->url('hadith') . '&' . http_build_query([
            'book' => $collection->slug, 'chapter' => $book->number, 'paginate' => self::HADITHS_PER_PAGE, 'page' => $page,
        ]);
        $firstPages = $this->apiService->getMany($books->mapWithKeys(fn(HadithBook $book) => [$book->id => $url($book, 1)])->all());

        return $books->mapWithKeys(function (HadithBook $book) use ($url, $firstPages) {
            try {
                $rows     = [];
                $page     = 1;
                $response = $firstPages[$book->id];

                // 404 is the answer for a book without hadiths.
                while ($page > 1 || $response['status'] !== 404) {
                    $hadiths = $this->checked($response)['hadiths'] ?? [];

                    foreach ($hadiths['data'] ?? [] as $hadith) {
                        // chapter=0 gives the whole collection, so look at the book of every hadith.
                        if ((string) ($hadith['chapter']['chapterNumber'] ?? '') === $book->number) {
                            $rows[] = $this->toHadith($hadith);
                        }
                    }

                    if ($page >= (int) ($hadiths['last_page'] ?? 1)) {
                        break;
                    }

                    $response = $this->apiService->get($url($book, ++$page));
                }

                return [$book->id => $rows];
            } catch (Throwable $e) {
                return [$book->id => $e];
            }
        })->all();
    }

    private function toHadith(array $hadith): array
    {
        $text = fn(string $field) => trim((string) ($hadith[$field] ?? '')) ?: null;

        return [
            'key'            => (string) $hadith['id'],
            'chapter_key'    => null,
            'chapter_number' => null,
            'number'         => $text('hadithNumber'),
            'heading'        => $text('headingArabic'),
            'text'           => $text('hadithArabic'),
            'volume'         => is_numeric($hadith['volume'] ?? null) ? (int) $hadith['volume'] : null,
            'status'         => $text('status') ? ucfirst($text('status')) : null,
            'graded_by'      => null,
            'translations'   => ['en' => [
                'narrator' => $text('englishNarrator'),
                'heading'  => $text('headingEnglish'),
                'text'     => $text('hadithEnglish'),
            ]],
        ];
    }

    private function get(string $endpoint, string $slug = ''): array
    {
        return $this->checked($this->apiService->get($this->url($endpoint, $slug)));
    }

    /** @param string $endpoint Key in config('services.hadith') */
    private function url(string $endpoint, string $slug = ''): string
    {
        $apiKey = config('services.hadith.api_key');

        if (empty($apiKey)) {
            throw new RuntimeException('HADITH_API_KEY is missing in the .env file.');
        }

        return str_replace(['{api_key}', '{book_slug}'], [$apiKey, rawurlencode($slug)], config("services.hadith.{$endpoint}"));
    }

    private function checked(array $response): array
    {
        if ($response['status'] !== 200) {
            throw new RuntimeException("hadithapi.com did not answer correctly (status {$response['status']}).");
        }

        return $response['result'] ?? [];
    }
}
