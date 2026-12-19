<?php
namespace App\Services\HadithCollection;

use App\Services\HadithJsonImportService;
use RuntimeException;

/** database/hadees/*.json, the same files the JSON verse import reads */
class JsonFileSource implements CollectionSource
{
    public function __construct(protected HadithJsonImportService $jsonImportService)
    {}

    public function collections(): array
    {
        return array_map(function (string $file) {
            $data = json_decode(file_get_contents(database_path("hadees/{$file}.json")), true);
            $meta = $data['metadata'] ?? null;

            if (! $meta || empty($meta['english']['title'])) {
                throw new RuntimeException("{$file}.json is not valid JSON or has no English title.");
            }

            return [
                'slug'             => $this->jsonImportService->bookSlug($file, $meta['english']['title']),
                'name'             => $meta['english']['title'],
                'writer'           => $meta['english']['author'] ?? null,
                'has_books'        => false,
                'has_chapters'     => ! empty($data['chapters']),
                'total_hadith'     => (int) ($meta['length'] ?? 0),
                'available_hadith' => count($data['hadiths'] ?? []),
                'translations'     => collect(['en' => 'english', 'ar' => 'arabic'])
                    ->map(fn(string $key) => [
                        'name'        => $meta[$key]['title'] ?? '',
                        'description' => ($meta[$key]['introduction'] ?? null) ?: null,
                    ])->all(),
            ];
        }, $this->jsonImportService->availableFiles());
    }
}
