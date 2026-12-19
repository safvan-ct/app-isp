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
 * Imports the verses of one chapter or of all, with the Arabic text and one translation per chosen language.
 *
 * It runs in the background (App\Jobs\RunImport). Each chapter is saved by itself, so one failure does not undo the
 * others. Importing again refreshes the texts of the chosen languages; the switches stay.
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

    /**
     * Hand the import to the queue worker. The log shows its progress and result.
     *
     * @param  string[]|null  $languages  Null = all. Without "ar", Arabic texts that exist already stay as they are.
     */
    public function queue(?int $chapterId, int $userId, ?array $languages = null): ImportLog
    {
        $chapters = $this->chapters($chapterId);

        return $this->importLogService->queue(
            ImportType::QURAN_VERSES,
            ImportSource::ALQURAN,
            $chapterId ? $this->title($chapters->sole()) : 'All chapters',
            $userId,
            ['quran_chapter_id' => $chapterId, 'languages' => $languages, 'total_parts' => $chapters->count()]
        );
    }

    /** One step of the import itself, called by the job. Null when there are chapters left for a next step. */
    public function perform(ImportLog $log): ?array
    {
        return $this->importLogService->perform($log, fn() => $this->import($this->chapters($log->quran_chapter_id), $log));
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
    private function import(Collection $chapters, ImportLog $log): ?array
    {
        $deadline = $this->importLogService->stepDeadline();
        $open     = $chapters->whereNotIn('id', [...$log->done_parts ?? [], ...$log->failed_parts ?? []]);
        $inARow   = 0;

        foreach ($open->chunk(self::GROUP)->values() as $index => $group) {
            // At least one group per step, or the import would never end.
            if ($index && now()->gte($deadline)) {
                return null;
            }

            $answers  = $this->source->verses($group->pluck('no_of_verses', 'id')->all(), $log->languages);
            $progress = ['results' => [], 'warnings' => []];
            $done     = [];
            $failed   = [];

            foreach ($group as $chapter) {
                try {
                    $rows = $answers[$chapter->id];

                    if ($rows instanceof Throwable) {
                        throw $rows;
                    }

                    $saved = DB::transaction(fn() => $this->save($chapter, $rows, (int) $log->created_by, $log->languages));

                    foreach ($this->missingLanguages($rows, $log->languages) as $language) {
                        $progress['warnings'][] = "Chapter \"{$chapter->id}\": The source does not have every verse in {$language}.";
                    }

                    $progress['results'][] = ['name' => $this->title($chapter)] + $saved;
                    $done[]                = $chapter->id;
                    $inARow                = 0;
                } catch (Throwable $e) {
                    $progress['warnings'][] = "Chapter \"{$chapter->id}\": " . $this->importLogService->explain($e);
                    $failed[]               = $chapter->id;
                    $inARow++;
                }
            }

            $stop = $inARow >= self::MAX_FAILURES;
            if ($stop) {
                $progress['warnings'][] = "Stopped after {$inARow} failed chapters in a row. The chapters after them were not requested.";
            }

            $this->importLogService->addProgress($log, $progress + [
                'new_count'     => array_sum(array_column($progress['results'], 'new')),
                'updated_count' => array_sum(array_column($progress['results'], 'updated')),
            ], $done, $failed);

            if ($stop) {
                break;
            }
        }

        $failed = count($log->failed_parts ?? []);

        return [
            'status'  => $failed === 0,
            'message' => ($failed ? "{$failed} chapter(s) failed." : 'Verses import completed.') . " New: {$log->new_count}, Updated: {$log->updated_count}",
        ];
    }

    /** @return array{new:int, updated:int} */
    private function save(QuranChapter $chapter, array $rows, int $userId, ?array $chosen): array
    {
        $existing = QuranVerse::where('quran_chapter_id', $chapter->id)->count();
        $now      = now();
        $verses   = [];

        foreach ($rows as $number => $row) {
            unset($row['translations']);
            $verses[] = $row + ['quran_chapter_id' => $chapter->id, 'number_in_chapter' => $number, 'created_at' => $now, 'updated_at' => $now];
        }

        foreach (array_chunk($verses, 200) as $chunk) {
            // A new verse always gets its Arabic text. An existing one only when Arabic was chosen.
            ! $chosen || in_array('ar', $chosen, true)
                ? QuranVerse::upsert(
                    $chunk,
                    ['quran_chapter_id', 'number_in_chapter'],
                    ['text', 'juz', 'manzil', 'ruku', 'hizb_quarter', 'sajda']
                )
                : QuranVerse::insertOrIgnore($chunk);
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
    private function missingLanguages(array $rows, ?array $chosen): array
    {
        $languages = array_diff($chosen ?? array_keys($this->source->editions()), ['ar']);
        $missing   = array_filter($languages, fn(string $lang) => collect($rows)->contains(fn(array $row) => empty($row['translations'][$lang])));

        return array_map(fn(string $lang) => config("app.languages.{$lang}", $lang), $missing);
    }

    private function title(QuranChapter $chapter): string
    {
        return "{$chapter->id}. " . ($chapter->translations->firstWhere('lang', 'en')?->name ?? $chapter->name);
    }
}
