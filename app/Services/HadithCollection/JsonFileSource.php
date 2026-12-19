<?php
namespace App\Services\HadithCollection;

use App\Models\HadithBook;
use App\Models\HadithCollection;
use Illuminate\Support\Collection;
use RuntimeException;

/** database/hadees/{collection slug}.json. The "chapters" of a file are the books of its collection. */
class JsonFileSource implements CollectionSource
{
    private ?string $lastSlug = null;
    private array $lastFile = [];

    public function collections(): array
    {
        return array_map(function (string $path) {
            $slug = basename($path, '.json');
            $data = $this->read($slug);
            $meta = $data['metadata'];

            return [
                'slug'             => $slug,
                'name'             => $meta['english']['title'],
                'writer'           => $meta['english']['author'] ?? null,
                'has_books'        => ! empty($data['chapters']),
                'has_chapters'     => false,
                'total_hadith'     => (int) ($meta['length'] ?? 0),
                'available_hadith' => count($data['hadiths'] ?? []),
                'translations'     => collect(['en' => 'english', 'ar' => 'arabic'])
                    ->map(fn(string $key) => [
                        'name'        => $meta[$key]['title'] ?? '',
                        'description' => ($meta[$key]['introduction'] ?? null) ?: null,
                    ])->all(),
            ];
        }, glob(database_path('hadees/*.json')) ?: []);
    }

    public function books(HadithCollection $collection): array
    {
        // A collection of type Other that staff added by hand has no file.
        if (! is_file($this->path($collection->slug))) {
            return [];
        }

        $data    = $this->read($collection->slug);
        $numbers = collect($data['hadiths'] ?? [])->groupBy('chapterId')->map->pluck('idInBook');

        return array_map(function (array $chapter) use ($numbers) {
            $hadiths = $numbers->get($chapter['id']);

            return [
                'number'       => (string) $chapter['id'],
                'hadith_start' => $hadiths?->min(),
                'hadith_end'   => $hadiths?->max(),
                'hadith_count' => $hadiths?->count() ?? 0,
                'names'        => ['en' => $chapter['english'] ?? null, 'ar' => $chapter['arabic'] ?? null],
            ];
        }, $data['chapters'] ?? []);
    }

    /** This source has nothing between a book and its hadiths. */
    public function chapters(HadithCollection $collection, Collection $books): array
    {
        return [];
    }

    public function hadiths(HadithCollection $collection, Collection $books): array
    {
        if (! is_file($this->path($collection->slug))) {
            return [];
        }

        $hadiths = collect($this->read($collection->slug)['hadiths'] ?? [])->groupBy('chapterId');

        return $books->mapWithKeys(fn(HadithBook $book) => [
            $book->id => $hadiths->get($book->number, collect())->map($this->toHadith(...))->all(),
        ])->all();
    }

    private function toHadith(array $hadith): array
    {
        $text = fn(?string $value) => trim((string) $value) ?: null;

        return [
            'key'            => (string) $hadith['id'],
            'chapter_key'    => null,
            'chapter_number' => null,
            'number'         => (string) $hadith['idInBook'],
            'heading'        => null,
            'text'           => $text($hadith['arabic'] ?? null),
            'volume'         => null,
            'status'         => null,
            'graded_by'      => null,
            'translations'   => ['en' => [
                'narrator' => $text($hadith['english']['narrator'] ?? null),
                'heading'  => null,
                'text'     => $text($hadith['english']['text'] ?? null),
            ]],
        ];
    }

    private function read(string $slug): array
    {
        // The books of one file are asked for in groups: do not read megabytes again for each group.
        if ($this->lastSlug === $slug) {
            return $this->lastFile;
        }

        $data = json_decode(file_get_contents($this->path($slug)), true);

        if (empty($data['metadata']['english']['title'])) {
            throw new RuntimeException("{$slug}.json is not valid JSON or has no English title.");
        }

        [$this->lastSlug, $this->lastFile] = [$slug, $data];

        return $data;
    }

    private function path(string $slug): string
    {
        return database_path('hadees/' . basename($slug) . '.json');
    }
}
