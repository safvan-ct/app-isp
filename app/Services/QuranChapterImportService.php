<?php
namespace App\Services;

use App\Enums\ImportSource;
use App\Enums\ImportType;
use App\Models\QuranChapter;
use App\Models\QuranChapterTranslation;
use App\Services\Quran\ChapterNames;
use App\Services\Quran\QuranSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Imports the 114 chapters with their Arabic, English and Malayalam names, in one request.
 *
 * The id of a chapter is its number. Importing again refreshes the Arabic and English names; slug, switches and
 * Malayalam names stay.
 */
class QuranChapterImportService
{
    public function __construct(
        protected QuranSource $source,
        protected ImportLogService $importLogService,
    ) {}

    /** @return array{status:bool, message:string, warnings:string[], new_count:int, updated_count:int, log_id:int} */
    public function importChapters(int $userId): array
    {
        return $this->importLogService->run(
            ImportType::QURAN_CHAPTERS,
            ImportSource::ALQURAN,
            'All chapters',
            fn() => $this->import($userId)
        );
    }

    private function import(int $userId): array
    {
        try {
            $rows = $this->source->chapters();
            $new  = count($rows) - QuranChapter::whereIn('id', array_column($rows, 'number'))->count();
            DB::transaction(fn() => $this->save($rows, $userId));
        } catch (Throwable $e) {
            return ['status' => false, 'message' => 'Import failed: ' . $this->importLogService->explain($e), 'warnings' => []];
        }

        $updated = count($rows) - $new;

        return [
            'status'        => true,
            'message'       => "Chapters import completed. New: {$new}, Updated: {$updated}",
            'warnings'      => [],
            'new_count'     => $new,
            'updated_count' => $updated,
        ];
    }

    private function save(array $rows, int $userId): void
    {
        $rows = collect($rows);

        QuranChapter::upsert($rows->map(fn(array $row) => [
            'id'           => $row['number'],
            'slug'         => Str::slug($row['english']),
            'name'         => $row['arabic'],
            'revelation'   => $row['revelation'],
            'no_of_verses' => $row['verses'],
        ])->all(), ['id'], ['name', 'revelation', 'no_of_verses']);

        QuranChapterTranslation::upsert($rows->map(fn(array $row) => [
            'quran_chapter_id' => $row['number'],
            'lang'             => 'en',
            'name'             => $row['english'],
            'name_tr'          => $row['meaning'],
            'created_by'       => $userId,
        ])->all(), ['quran_chapter_id', 'lang'], ['name', 'name_tr']);

        // These are ours, not from the source: never replace what staff wrote.
        QuranChapterTranslation::insertOrIgnore($rows
            ->filter(fn(array $row) => ChapterNames::malayalam($row['number']))
            ->map(fn(array $row) => [
                'quran_chapter_id' => $row['number'],
                'lang'             => 'ml',
                'name'             => ChapterNames::malayalam($row['number']),
                'created_by'       => $userId,
                'created_at'       => now(),
                'updated_at'       => now(),
            ])->values()->all());
    }
}
