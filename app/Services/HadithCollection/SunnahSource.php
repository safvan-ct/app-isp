<?php
namespace App\Services\HadithCollection;

use App\Models\HadithBook;
use App\Models\HadithCollection;
use App\Services\ApiService;
use Closure;
use Illuminate\Support\Collection;
use RuntimeException;
use Throwable;

/** https://api.sunnah.com/v1 */
class SunnahSource implements CollectionSource
{
    private const PER_PAGE = 50;

    /** The most that the API gives. */
    private const PER_PAGE_IN_BOOK = 100;

    public function __construct(protected ApiService $apiService)
    {}

    public function collections(): array
    {
        return array_map($this->toRow(...), $this->getAll('collections'));
    }

    public function books(HadithCollection $collection): array
    {
        return array_map(fn(array $book) => [
            'number'       => (string) $book['bookNumber'],
            'hadith_start' => $book['hadithStartNumber'] ?? null,
            'hadith_end'   => $book['hadithEndNumber'] ?? null,
            'hadith_count' => $book['numberOfHadith'] ?? null,
            'names'        => array_column($book['book'] ?? [], 'name', 'lang'),
        ], $this->getAll('collections/' . rawurlencode($collection->slug) . '/books'));
    }

    public function chapters(HadithCollection $collection, Collection $books): array
    {
        return $this->perBook($collection, $books, 'chapters', $this->toChapter(...));
    }

    public function hadiths(HadithCollection $collection, Collection $books): array
    {
        return $this->perBook($collection, $books, 'hadiths', $this->toHadith(...));
    }

    /** What is inside some books, by book id: the items, or the error of that book. */
    private function perBook(HadithCollection $collection, Collection $books, string $what, Closure $toRow): array
    {
        $path = fn(HadithBook $book) => 'collections/' . rawurlencode($collection->slug) . '/books/' . rawurlencode($book->number) . "/{$what}";

        // Most books fit on one page, so the first pages are loaded together.
        $firstPages = $this->apiService->getMany(
            $books->mapWithKeys(fn(HadithBook $book) => [$book->id => $this->url($path($book), 1, self::PER_PAGE_IN_BOOK)])->all(),
            $this->headers()
        );

        return $books->mapWithKeys(function (HadithBook $book) use ($path, $firstPages, $toRow) {
            try {
                $items = $this->getAll($path($book), self::PER_PAGE_IN_BOOK, $firstPages[$book->id]);

                return [$book->id => array_map($toRow, $items)];
            } catch (Throwable $e) {
                return [$book->id => $e];
            }
        })->all();
    }

    /**
     * The items of every page.
     *
     * @param  array|null  $response  The first page, when it is loaded already
     */
    private function getAll(string $path, int $perPage = self::PER_PAGE, ?array $response = null): array
    {
        $items = [];
        $page  = 1;

        do {
            $response ??= $this->apiService->get($this->url($path, $page, $perPage), $this->headers());

            if ($response['status'] !== 200) {
                throw new RuntimeException("sunnah.com did not answer correctly (status {$response['status']}).");
            }

            array_push($items, ...$response['result']['data'] ?? []);

            $next     = (int) ($response['result']['next'] ?? 0);
            $more     = $next > $page;
            $page     = $next;
            $response = null;
        } while ($more);

        return $items;
    }

    private function url(string $path, int $page, int $perPage): string
    {
        return config('services.sunnah.url') . "/{$path}?limit={$perPage}&page={$page}";
    }

    private function headers(): array
    {
        $apiKey = config('services.sunnah.api_key');

        if (empty($apiKey)) {
            throw new RuntimeException('SUNNAH_API_KEY is missing in the .env file.');
        }

        return ['X-API-Key' => $apiKey];
    }

    private function toChapter(array $item): array
    {
        $texts = collect($item['chapter'] ?? [])->keyBy('lang');
        $key   = (string) $item['chapterId'];

        return [
            'key'    => $key,
            'number' => (string) ($texts->pluck('chapterNumber')->first(fn($number) => filled($number)) ?? $key),
            'texts'  => $texts->map(fn(array $text) => [
                'name'        => $this->plainText($text['chapterTitle'] ?? null),
                'description' => $this->plainText($text['intro'] ?? null),
            ])->all(),
        ];
    }

    private function toHadith(array $item): array
    {
        $texts   = collect($item['hadith'] ?? [])->keyBy('lang');
        $chapter = (string) ($item['chapterId'] ?? '');
        $first   = fn(string $field) => $texts->pluck($field)->first(fn($value) => filled($value));
        $grades  = collect($texts['en']['grades'] ?? [])->whereNotNull('grade');

        return [
            'key'            => (string) ($texts['ar']['urn'] ?? $first('urn')),
            // "0.00" is a hadith that is not in a chapter.
            'chapter_key'    => (float) $chapter || $first('chapterTitle') ? $chapter : null,
            'chapter_number' => $first('chapterNumber'),
            'number'         => trim((string) ($item['hadithNumber'] ?? '')) ?: null,
            'heading'        => null,
            'text'           => $this->bodyText($texts['ar']['body'] ?? null),
            'volume'         => null,
            'status'         => $grades->pluck('grade')->map(trim(...))->filter()->unique()->implode(' / ') ?: null,
            'graded_by'      => $grades->pluck('graded_by')->filter()->unique()->implode(' / ') ?: null,
            'translations'   => ['en' => ['narrator' => null, 'heading' => null, 'text' => $this->bodyText($texts['en']['body'] ?? null)]],
        ];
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

    /** The text of a hadith is HTML: a single line break means nothing there, a paragraph or an empty line does. */
    private function bodyText(?string $html): ?string
    {
        $html = preg_replace('/\n\s*\n|<\/(p|div|blockquote)>/i', '<br><br>', str_replace("\r", '', (string) $html));
        $html = preg_replace('/\s+/', ' ', $html);

        return $this->plainText(preg_replace('/ ?(<br ?\/?>) ?/i', '$1', $html));
    }

    private function plainText(?string $html): ?string
    {
        $text = preg_replace('/<br\s*\/?>/i', "\n", str_replace("\r", '', (string) $html));
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace('/\n{3,}/', "\n\n", $text)) ?: null;
    }
}
