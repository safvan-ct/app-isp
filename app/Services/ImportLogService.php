<?php
namespace App\Services;

use App\Enums\ImportSource;
use App\Enums\ImportStatus;
use App\Enums\ImportType;
use App\Jobs\RunImport;
use App\Models\ImportLog;
use App\Repository\ImportLog\ImportLogInterface;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * The one place that writes import logs. Every Quran and hadith import runs inside run() or, in the background, inside perform().
 */
class ImportLogService
{
    /** How many hadith, page or chapter numbers are kept for one kind of problem. */
    private const MAX_REFS = 50;

    /** How many different kinds of problems are kept. */
    private const MAX_ISSUES = 100;

    public function __construct(
        protected ImportLogInterface $importLogRepository
    ) {}

    /**
     * Run an import and log it.
     *
     * @param  Closure(ImportLog): array  $import  Returns status, message, and optionally
     *                                                   warnings, results, new_count, updated_count, skipped_count.
     * @param  array  $details  hadith_collection_id, hadith_book_id, hadith_chapter_id, quran_chapter_id, total_parts, done_parts
     * @return array The import result, plus log_id.
     */
    public function run(
        ImportType $type,
        ImportSource $source,
        string $title,
        Closure $import,
        array $details = []
    ): array {
        $log = $this->importLogRepository->store($details + [
            'type'       => $type,
            'source'     => $source,
            'title'      => $title,
            'status'     => ImportStatus::RUNNING,
            'created_by' => Auth::id(),
            'started_at' => now(),
        ]);

        return $this->perform($log, $import);
    }

    /**
     * Log an import and leave the work to the queue worker. The details are the same as in run().
     *
     * @throws ValidationException When this kind of import of this source is waiting or running already
     */
    public function queue(ImportType $type, ImportSource $source, string $title, int $userId, array $details = []): ImportLog
    {
        if ($busy = $this->importLogRepository->findBusy($type, $source)) {
            throw ValidationException::withMessages([
                'type' => "\"{$busy->title}\" is already being imported from {$source->label()}. Wait until it is finished: see Import Logs.",
            ]);
        }

        $log = $this->importLogRepository->store($details + [
            'type'       => $type,
            'source'     => $source,
            'title'      => $title,
            'status'     => ImportStatus::QUEUED,
            'created_by' => $userId,
            'started_at' => now(),
        ]);

        RunImport::dispatch($log->id);

        return $log;
    }

    /**
     * Do the work of a log that exists already, or one step of it, and write down how it ended.
     *
     * @param  Closure(ImportLog): ?array  $import  Returns null when there is work left for a next step
     */
    public function perform(ImportLog $log, Closure $import): ?array
    {
        $this->importLogRepository->update(
            ['status' => ImportStatus::RUNNING] + ($log->status === ImportStatus::QUEUED ? ['started_at' => now()] : []),
            $log
        );

        try {
            $result = $import($log);
        } catch (Throwable $e) {
            $this->finish($log, ['status' => false, 'message' => $e->getMessage()]);
            throw $e;
        }

        if ($result === null) {
            return null;
        }

        $result['message']  = $this->hideKeys($result['message'] ?? '');
        $result['warnings'] = array_map($this->hideKeys(...), $result['warnings'] ?? []);
        $this->finish($log, $result);

        return $result + ['log_id' => $log->id];
    }

    /** For a check that found nothing: its log would only fill the list. */
    public function discard(int $logId): void
    {
        if ($log = $this->importLogRepository->find($logId)) {
            $this->importLogRepository->destroy($log);
        }
    }

    /** When the step of a background import that starts now should end. */
    public function stepDeadline(): Carbon
    {
        return now()->addSeconds(config('queue.import_step_seconds'));
    }

    /**
     * Add what a part of an import did to the numbers and notes of the log. Also shows that the import is still alive.
     *
     * @param  array{new_count?:int, updated_count?:int, skipped_count?:int, results?:array, warnings?:string[]}  $progress
     * @param  array<int|string>  $done  Parts that are imported now. Write them together with their numbers: a next step skips them.
     * @param  array<int|string>  $failed
     */
    public function addProgress(ImportLog $log, array $progress, array $done = [], array $failed = []): void
    {
        $results = array_column($log->results ?? [], null, 'name');

        foreach ($progress['results'] ?? [] as $result) {
            $results[$result['name']] ??= ['name' => $result['name'], 'new' => 0, 'updated' => 0];
            $results[$result['name']]['new'] += $result['new'];
            $results[$result['name']]['updated'] += $result['updated'];
        }

        $this->importLogRepository->update([
            'new_count'     => $log->new_count + ($progress['new_count'] ?? 0),
            'updated_count' => $log->updated_count + ($progress['updated_count'] ?? 0),
            'skipped_count' => $log->skipped_count + ($progress['skipped_count'] ?? 0),
            'results'       => array_values($results) ?: null,
            'issues'        => $this->groupIssues($progress['warnings'] ?? [], $log->issues ?? []),
            'done_parts'    => $done ? [...$log->done_parts ?? [], ...$done] : $log->done_parts,
            'failed_parts'  => $failed ? [...$log->failed_parts ?? [], ...$failed] : $log->failed_parts,
        ], $log);
    }

    /** The background job ended without finishing its log. */
    public function crashed(ImportLog $log, ?Throwable $e): void
    {
        if ($e) {
            $this->explain($e);
        }

        if ($log->isOpen()) {
            $this->finish($log, ['status' => false, 'message' => 'The import ended unexpectedly. Start it again: what is here already is not doubled.']);
        }
    }

    /** Text for staff about an error in an import. The real error goes to the application log. */
    public function explain(Throwable $e): string
    {
        Log::error('[Import] ' . $this->hideKeys($e->getMessage()), ['trace' => $e->getTraceAsString()]);

        return match (true) {
            // The sources throw this with a text for staff. Database errors extend it, so compare the exact class.
            $e::class === RuntimeException::class => $e->getMessage(),
            $e instanceof PDOException            => 'the data could not be saved.',
            default                               => 'the source sent data in an unexpected format.',
        };
    }

    /** Mark one page or collection as imported. Also shows that the import is still alive. */
    public function partDone(ImportLog $log, int | string $part): void
    {
        $this->importLogRepository->update([
            'done_parts'   => array_values(array_unique([...$log->done_parts ?? [], $part])),
            'failed_parts' => array_values(array_diff($log->failed_parts ?? [], [$part])),
        ], $log);
    }

    public function partFailed(ImportLog $log, int | string $part): void
    {
        $this->importLogRepository->update([
            'failed_parts' => array_values(array_unique([...$log->failed_parts ?? [], $part])),
        ], $log);
    }

    private function finish(ImportLog $log, array $result): void
    {
        $this->addProgress($log, $result);
        $somethingFailed = ! $result['status'] || $log->failed_parts;

        $this->importLogRepository->update([
            'status'       => match (true) {
                ! $somethingFailed => ImportStatus::COMPLETED,
                ! $log->done_parts => ImportStatus::FAILED,
                default            => ImportStatus::PARTIAL,
            },
            'message'      => $this->hideKeys($result['message']),
            'completed_at' => now(),
        ], $log);
    }

    /**
     * "Hadith #5: no English text" for 3,000 hadiths becomes one reason with a count and the first numbers.
     * "Page 3: ...", 'Collection "Name": ...' and 'Book "bukhari 65": ...' and 'Chapter "2": ...' are grouped the same way.
     *
     * @param  string[]  $warnings
     * @param  array  $known  What the log has already
     * @return array<int, array{reason:string, unit:?string, count:int, refs:string[]}>
     */
    private function groupIssues(array $warnings, array $known): array
    {
        $issues = array_column($known, null, 'reason');

        foreach ($warnings as $warning) {
            $warning = $this->hideKeys($warning);
            $hasRef  = preg_match('/^(Hadith #|Page |Collection "|Book "|Chapter ")([^":]+)"?: /', $warning, $match);
            $reason  = ucfirst($hasRef ? substr($warning, strlen($match[0])) : $warning);

            $issues[$reason] ??= ['reason' => $reason, 'unit' => $hasRef ? strtolower(trim($match[1], ' #"')) : null, 'count' => 0, 'refs' => []];
            $issues[$reason]['count']++;

            if ($hasRef && count($issues[$reason]['refs']) < self::MAX_REFS) {
                $issues[$reason]['refs'][] = $match[2];
            }
        }

        return array_slice(array_values($issues), 0, self::MAX_ISSUES);
    }

    /** A failed HTTP call can repeat the whole URL, including the API key. */
    private function hideKeys(string $text): string
    {
        return preg_replace('/(api_?key=)[^&\s"\']+/i', '$1***', $text);
    }
}
