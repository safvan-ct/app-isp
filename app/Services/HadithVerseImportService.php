<?php

namespace App\Services;

use App\Enums\HadithCollectionType;
use App\Enums\HadithImportType;
use App\Models\HadithBook;
use App\Models\HadithChapter;
use App\Models\HadithImportLog;
use App\Models\HadithVerse;
use App\Models\HadithVerseTranslation;
use App\Repository\Hadith\HadithImportLogInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * NOT IN USE: no route calls this. It still expects a book to be a whole work, as it was before books
 * became the parts of a collection. Kept as the base for the new hadith import (AGENTS.md, section 12).
 */
class HadithVerseImportService
{
    protected string $baseUrl;

    public function __construct(
        protected ApiService $apiService,
        protected HadithImportLogService $importLogService,
        protected HadithImportLogInterface $hadithImportLogRepository,
    ) {
        $this->baseUrl = str_replace('{api_key}', (string) config('services.hadith.api_key'), config('services.hadith.hadith'));
    }

    /**
     * Import the hadiths of a book, or of one chapter.
     *
     *  - Never imported, or $force → all pages.
     *  - Last run completed        → nothing to do.
     *  - Last run not completed    → only the pages that are still missing.
     *
     * @return array{status:bool, message:string, new_count?:int, updated_count?:int, warnings:string[], log_id?:int}
     */
    public function importVerses(?int $bookId = null, ?int $chapterId = null, bool $force = false): array
    {
        $book = $bookId ? HadithBook::with('translations')->find($bookId) : null;
        if (! $book) {
            return ['status' => false, 'message' => 'Please select a book to import verses.', 'warnings' => []];
        }

        $chapter = $chapterId ? HadithChapter::where('hadith_book_id', $bookId)->find($chapterId) : null;
        if ($chapterId && ! $chapter) {
            return ['status' => false, 'message' => "Chapter ID {$chapterId} not found for this book.", 'warnings' => []];
        }

        $title = $book->displayName() . ($chapter ? ", chapter {$chapter->chapter_number}" : '');
        $last  = $force ? null : $this->hadithImportLogRepository->latestForBook(HadithImportType::VERSES, $bookId, $chapterId);

        if ($last?->isCompleted()) {
            return ['status' => true, 'message' => "{$title} is already fully imported.", 'warnings' => []];
        }

        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $url = "{$this->baseUrl}&book={$book->slug}&paginate=500" . ($chapter ? "&chapter={$chapter->chapter_number}" : '');

        return $this->importLogService->run(
            HadithImportType::VERSES,
            HadithCollectionType::HADITH,
            $title,
            fn(HadithImportLog $log) => $this->import($url, $title, $log),
            [
                'hadith_book_id'    => $bookId,
                'hadith_chapter_id' => $chapterId,
                'total_parts'       => $last?->total_parts,
                'done_parts'        => $last?->done_parts,
            ]
        );
    }

    // -----------------------------------------------------------------------
    // Private helpers
    // -----------------------------------------------------------------------

    private function import(string $url, string $title, HadithImportLog $log): array
    {
        $firstPage = $this->apiService->get("{$url}&page=1");

        if (Arr::get($firstPage, 'status') !== 200) {
            Log::error("[HadithVerseImport] First page failed for {$title}.", ['status' => Arr::get($firstPage, 'status')]);

            return ['status' => false, 'message' => 'hadithapi.com did not answer correctly (status ' . Arr::get($firstPage, 'status') . ').', 'warnings' => []];
        }

        $totalPages = (int) Arr::get($firstPage, 'result.hadiths.last_page', 0);

        if ($totalPages === 0) {
            return ['status' => false, 'message' => "hadithapi.com has no hadiths for {$title}.", 'warnings' => []];
        }

        $log->update(['total_parts' => $totalPages]);

        $resumed  = ! empty($log->done_parts);
        $warnings = [];
        $newCount = $updatedCount = 0;

        foreach (array_diff(range(1, $totalPages), $log->done_parts ?? []) as $page) {
            try {
                $ok = $this->processPage($page, $url, $title, $warnings, $newCount, $updatedCount);
            } catch (Throwable $e) {
                Log::error("[HadithVerseImport] Page {$page}: {$e->getMessage()}", ['trace' => $e->getTraceAsString()]);
                $warnings[] = "Page {$page}: stopped by an unexpected error.";
                $ok         = false;
            }

            $ok ? $this->importLogService->partDone($log, $page) : $this->importLogService->partFailed($log, $page);
        }

        $failed  = count($log->failed_parts ?? []);
        $message = $failed
            ? "{$failed} of {$totalPages} page(s) of {$title} failed. Import again to load only the missing pages."
            : ($resumed ? "The missing pages of {$title} are imported." : "{$title} is fully imported.");

        return [
            'status'        => $failed === 0,
            'message'       => "{$message} (New: {$newCount}, Updated: {$updatedCount})",
            'warnings'      => $warnings,
            'new_count'     => $newCount,
            'updated_count' => $updatedCount,
        ];
    }

    /**
     * Process a single API page.
     * Returns true on success, false on HTTP/API error.
     * Throws \Exception on unexpected/fatal errors (caller handles them).
     *
     * @param  array  $warnings       Passed by reference.
     * @param  int    $newCount       Passed by reference.
     * @param  int    $updatedCount   Passed by reference.
     */
    private function processPage(
        int $page,
        string $urlBase,
        string $scope,
        array &$warnings,
        int &$newCount,
        int &$updatedCount
    ): bool {
        $response = $this->apiService->get("{$urlBase}&page={$page}");

        if (Arr::get($response, 'status') !== 200) {
            $reason = Arr::get($response, 'message') ?? 'HTTP error';
            Log::error("[HadithVerseImport] Page {$page} HTTP error for {$scope}: {$reason}");
            $warnings[] = "Page {$page}: could not be loaded from the API. {$reason}";
            return false;
        }

        $data = Arr::get($response, 'result.hadiths.data', []);

        if (empty($data)) {
            Log::warning("[HadithVerseImport] Empty data on page {$page} for {$scope}.");
            return true; // Empty page = success (nothing to import)
        }

        $now          = now();
        $countsBefore = [$newCount, $updatedCount];

        try {
            DB::transaction(function () use ($data, $now, $page, &$newCount, &$updatedCount, &$warnings) {
                foreach ($data as $hadith) {
                    $apiId = Arr::get($hadith, 'id');

                    if (! $apiId) {
                        $reason     = "Hadith #" . (int) Arr::get($hadith, 'hadithNumber') . ": missing ID.";
                        $warnings[] = $reason;
                        Log::warning("[HadithVerseImport] Hadith has no ID.", ['hadith' => Arr::only($hadith, ['hadithNumber'])]);
                        continue;
                    }

                    $hadithBookId = Arr::get($hadith, 'book.id');
                    $hadithChapId = Arr::get($hadith, 'chapter.id');
                    $chapterNum   = Arr::get($hadith, 'chapter.chapterNumber');
                    $hadithNum    = (int) Arr::get($hadith, 'hadithNumber', 0);

                    if (! $hadithBookId || ! $hadithChapId) {
                        $reason     = "Hadith #{$hadithNum}: missing book or chapter ID.";
                        $warnings[] = $reason;
                        Log::warning("[HadithVerseImport] {$reason}");
                        continue;
                    }

                    $exists = HadithVerse::where('id', $apiId)->exists();

                    HadithVerse::updateOrInsert(
                        ['id' => $apiId],
                        [
                            'hadith_book_id'    => $hadithBookId,
                            'hadith_chapter_id' => $hadithChapId,
                            'chapter_number'    => $chapterNum,
                            'hadith_number'     => $hadithNum,
                            'heading'           => Arr::get($hadith, 'headingArabic') ?: null,
                            'text'              => Arr::get($hadith, 'hadithArabic') ?: null,
                            'volume'            => Arr::get($hadith, 'volume'),
                            'status'            => strtolower(Arr::get($hadith, 'status', '')),
                            'is_active'         => 1,
                            'updated_at'        => $now,
                            'created_at'        => $now,
                        ]
                    );

                    $exists ? $updatedCount++ : $newCount++;

                    // English translation
                    $enText    = Arr::get($hadith, 'hadithEnglish');
                    $enHeading = Arr::get($hadith, 'headingEnglish');
                    $narrator  = Arr::get($hadith, 'narrator');

                    if ($enText) {
                        HadithVerseTranslation::updateOrInsert(
                            ['hadith_verse_id' => $apiId, 'lang' => 'en'],
                            [
                                'narrator'         => $narrator,
                                'heading'          => $enHeading ?: null,
                                'text'             => $enText,
                                'status_romanized' => strtolower(Arr::get($hadith, 'status', '')),
                                'is_active'        => 1,
                                'created_by'       => 1,
                                'updated_at'       => $now,
                                'created_at'       => $now,
                            ]
                        );
                    } else {
                        $reason     = "Hadith #{$hadithNum}: no English text.";
                        $warnings[] = $reason;
                        Log::warning("[HadithVerseImport] {$reason}");
                    }
                }
            });
        } catch (\Exception $e) {
            // DB transaction failed — the entire page's writes were rolled back.
            // Record as page-level failure and bubble up as false (not as exception).
            [$newCount, $updatedCount] = $countsBefore;
            Log::error("[HadithVerseImport] DB transaction failed on page {$page}: " . $e->getMessage());
            $warnings[] = "Page {$page}: could not be saved.";
            return false;
        }

        Log::info("[HadithVerseImport] Processed page {$page} for {$scope}.");

        unset($data);
        gc_collect_cycles();

        return true;
    }
}
