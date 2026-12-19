<?php
namespace App\Services\HadithCollection;

use App\Models\HadithCollection;
use Illuminate\Support\Collection;
use RuntimeException;

/** database/hadees/{collection slug}.json. The "chapters" of a file are the books of its collection. */
class JsonFileSource implements CollectionSource
{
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

    private function read(string $slug): array
    {
        $data = json_decode(file_get_contents($this->path($slug)), true);

        if (empty($data['metadata']['english']['title'])) {
            throw new RuntimeException("{$slug}.json is not valid JSON or has no English title.");
        }

        return $data;
    }

    private function path(string $slug): string
    {
        return database_path('hadees/' . basename($slug) . '.json');
    }
}
