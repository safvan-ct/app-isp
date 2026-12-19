<?php
namespace App\Services;

use App\Enums\ImportSource;
use App\Enums\ImportType;
use App\Models\ImportLog;
use App\Models\QuranChapter;
use App\Models\QuranVerse;
use App\Models\QuranVerseTranslation;
use App\Services\Quran\QuranSource;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Imports the verses of one chapter or of all, with the Arabic text and one translation per language.
 *
 * It runs in the background (App\Jobs\RunImport). Each chapter is saved by itself, so one failure does not undo the
 * others. Importing again refreshes the texts; the switches stay.
 */
class QuranVerseImportService
{
    /** Chapters that are requested at the same time. The source allows 12 requests per second. */
    private const GROUP = 5;

    /** After this many failed chapters in a row the source is down or refuses us: stop asking. */
    private const MAX_FAILURES = 5;

    public function __construct(
        protected QuranSource $source,
        protected ImportLogService $importLogService,
    ) {}

    /** Hand the import to the queue worker. The log shows its progress and result. */
    public function queue(?int $chapterId, int $userId): ImportLog
    {
        $chapters = $this->chapters($chapterId);

        return $this->importLogService->queue(
            ImportType::QURAN_VERSES,
            ImportSource::ALQURAN,
            $chapterId ? $this->title($chapters->sole()) : 'All chapters',
            $userId,
            ['quran_chapter_id' => $chapterId, 'total_parts' => $chapters->count()]
        );
    }

    /** The import itself, called by the job. */
    public function perform(ImportLog $log): array
    {
        return $this->importLogService->perform(
            $log,
            fn() => $this->import($this->chapters($log->quran_chapter_id), (int) $log->created_by, $log)
        );
    }

    /** @return Collection<int, QuranChapter> */
    private function chapters(?int $chapterId): Collection
    {
        return QuranChapter::with('translations')
            ->when($chapterId, fn($q) => $q->where('id', $chapterId))
            ->orderBy('id')
            ->get();
    }

    /** @param Collection<int, QuranChapter> $chapters */
    private function import(Collection $chapters, int $userId, ImportLog $log): array
    {
        $results  = [];
        $warnings = [];
        $failed   = 0;
        $inARow   = 0;

        foreach ($chapters->chunk(self::GROUP) as $group) {
            $answers = $this->source->verses($group->pluck('no_of_verses', 'id')->all());

            foreach ($group as $chapter) {
                try {
                    $rows = $answers[$chapter->id];

                    if ($rows instanceof Throwable) {
                        throw $rows;
                    }

                    $results[] = ['name' => $this->title($chapter)] + DB::transaction(fn() => $this->save($chapter, $rows, $userId));

                    foreach ($this->missingLanguages($rows) as $language) {
                        $warnings[] = "Chapter \"{$chapter->id}\": The source does not have every verse in {$language}.";
                    }

                    $inARow = 0;
                    $this->importLogService->partDone($log, $chapter->id);
                } catch (Throwable $e) {
                    $failed++;
                    $inARow++;
                    $warnings[] = "Chapter \"{$chapter->id}\": " . $this->importLogService->explain($e);
                    $this->importLogService->partFailed($log, $chapter->id);
                }
            }

            if ($inARow >= self::MAX_FAILURES) {
                $warnings[] = "Stopped after {$inARow} failed chapters in a row. The chapters after them were not requested.";
                break;
            }
        }

        $new     = array_sum(array_column($results, 'new'));
        $updated = array_sum(array_column($results, 'updated'));

        return [
            'status'        => $failed === 0,
            'message'       => ($failed ? "{$failed} chapter(s) failed." : 'Verses import completed.') . " New: {$new}, Updated: {$updated}",
            'warnings'      => $warnings,
            'results'       => $results,
            'new_count'     => $new,
            'updated_count' => $updated,
        ];
    }

    /** @return array{new:int, updated:int} */
    private function save(QuranChapter $chapter, array $rows, int $userId): array
    {
        $existing = QuranVerse::where('quran_chapter_id', $chapter->id)->count();
        $verses   = [];

        foreach ($rows as $number => $row) {
            unset($row['translations']);
            $verses[] = $row + ['quran_chapter_id' => $chapter->id, 'number_in_chapter' => $number];
        }

        foreach (array_chunk($verses, 200) as $chunk) {
            QuranVerse::upsert(
                $chunk,
                ['quran_chapter_id', 'number_in_chapter'],
                ['text', 'juz', 'manzil', 'ruku', 'hizb_quarter', 'sajda']
            );
        }

        $ids          = QuranVerse::where('quran_chapter_id', $chapter->id)->pluck('id', 'number_in_chapter');
        $translations = [];

        foreach ($rows as $number => $row) {
            foreach ($row['translations'] as $lang => $text) {
                $translations[] = [
                    'quran_chapter_id'  => $chapter->id,
                    'quran_verse_id'    => $ids[$number],
                    'number_in_chapter' => $number,
                    'lang'              => $lang,
                    'text'              => $text,
                    'created_by'        => $userId,
                ];
            }
        }

        foreach (array_chunk($translations, 200) as $chunk) {
            QuranVerseTranslation::upsert($chunk, ['quran_verse_id', 'lang'], ['text']);
        }

        return ['new' => $ids->count() - $existing, 'updated' => $existing];
    }

    /** @return string[] Names of languages that lack at least one verse */
    private function missingLanguages(array $rows): array
    {
        $languages = array_diff(array_keys($this->source->editions()), ['ar']);
        $missing   = array_filter($languages, fn(string $lang) => collect($rows)->contains(fn(array $row) => empty($row['translations'][$lang])));

        return array_map(fn(string $lang) => config("app.languages.{$lang}", $lang), $missing);
    }

    private function title(QuranChapter $chapter): string
    {
        return "{$chapter->id}. " . ($chapter->translations->firstWhere('lang', 'en')?->name ?? $chapter->name);
    }
}
