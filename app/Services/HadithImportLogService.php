<?php
namespace App\Services;

use App\Enums\HadithCollectionType;
use App\Enums\HadithImportStatus;
use App\Enums\HadithImportType;
use App\Jobs\ImportHadithParts;
use App\Models\HadithImportLog;
use App\Repository\Hadith\HadithImportLogInterface;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * The one place that writes hadith import logs. Every hadith import runs inside run() or, in the background, inside perform().
 */
class HadithImportLogService
{
    /** How many hadith or page numbers are kept for one kind of problem. */
    private const MAX_REFS = 50;

    /** How many different kinds of problems are kept. */
    private const MAX_ISSUES = 100;

    public function __construct(
        protected HadithImportLogInterface $hadithImportLogRepository
    ) {}

    /**
     * Run an import and log it.
     *
     * @param  Closure(HadithImportLog): array  $import  Returns status, message, and optionally
     *                                                   warnings, results, new_count, updated_count, skipped_count.
     * @param  array  $details  hadith_collection_id, hadith_book_id, hadith_chapter_id, total_parts, done_parts
     * @return array The import result, plus log_id.
     */
    public function run(
        HadithImportType $type,
        HadithCollectionType $source,
        string $title,
        Closure $import,
        array $details = []
    ): array {
        $log = $this->hadithImportLogRepository->store($details + [
            'type'       => $type,
            'source'     => $source,
            'title'      => $title,
            'status'     => HadithImportStatus::RUNNING,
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
    public function queue(HadithImportType $type, HadithCollectionType $source, string $title, int $userId, array $details = []): HadithImportLog
    {
        if ($busy = $this->hadithImportLogRepository->findBusy($type, $source)) {
            throw ValidationException::withMessages([
                'type' => "\"{$busy->title}\" is already being imported from {$source->label()}. Wait until it is finished: see Import Logs.",
            ]);
        }

        $log = $this->hadithImportLogRepository->store($details + [
            'type'       => $type,
            'source'     => $source,
            'title'      => $title,
            'status'     => HadithImportStatus::QUEUED,
            'created_by' => $userId,
            'started_at' => now(),
        ]);

        ImportHadithParts::dispatch($log->id);

        return $log;
    }

    /** Do the work of a log that exists already, and write down how it ended. */
    public function perform(HadithImportLog $log, Closure $import): array
    {
        $this->hadithImportLogRepository->update(['status' => HadithImportStatus::RUNNING, 'started_at' => now()], $log);

        try {
            $result = $import($log);
        } catch (Throwable $e) {
            $this->finish($log, ['status' => false, 'message' => $this->hideKeys($e->getMessage())]);
            throw $e;
        }

        $result['message']  = $this->hideKeys($result['message'] ?? '');
        $result['warnings'] = array_map($this->hideKeys(...), $result['warnings'] ?? []);
        $this->finish($log, $result);

        return $result + ['log_id' => $log->id];
    }

    /** The background job ended without finishing its log. */
    public function crashed(HadithImportLog $log, ?Throwable $e): void
    {
        if ($e) {
            $this->explain($e);
        }

        if (in_array($log->status, [HadithImportStatus::QUEUED, HadithImportStatus::RUNNING], true)) {
            $this->finish($log, ['status' => false, 'message' => 'The import ended unexpectedly. Start it again: what is here already is not doubled.']);
        }
    }

    /** Text for staff about an error in an import. The real error goes to the application log. */
    public function explain(Throwable $e): string
    {
        Log::error('[HadithImport] ' . $this->hideKeys($e->getMessage()), ['trace' => $e->getTraceAsString()]);

        return match (true) {
            // The sources throw this with a text for staff. Database errors extend it, so compare the exact class.
            $e::class === RuntimeException::class => $e->getMessage(),
            $e instanceof PDOException            => 'the data could not be saved.',
            default                               => 'the source sent data in an unexpected format.',
        };
    }

    /** Mark one page or collection as imported. Also shows that the import is still alive. */
    public function partDone(HadithImportLog $log, int | string $part): void
    {
        $this->hadithImportLogRepository->update([
            'done_parts'   => array_values(array_unique([...$log->done_parts ?? [], $part])),
            'failed_parts' => array_values(array_diff($log->failed_parts ?? [], [$part])),
        ], $log);
    }

    public function partFailed(HadithImportLog $log, int | string $part): void
    {
        $this->hadithImportLogRepository->update([
            'failed_parts' => array_values(array_unique([...$log->failed_parts ?? [], $part])),
        ], $log);
    }

    private function finish(HadithImportLog $log, array $result): void
    {
        $somethingFailed = ! $result['status'] || $log->failed_parts;

        $this->hadithImportLogRepository->update([
            'status'        => match (true) {
                ! $somethingFailed => HadithImportStatus::COMPLETED,
                ! $log->done_parts => HadithImportStatus::FAILED,
                default            => HadithImportStatus::PARTIAL,
            },
            'new_count'     => $result['new_count'] ?? 0,
            'updated_count' => $result['updated_count'] ?? 0,
            'skipped_count' => $result['skipped_count'] ?? 0,
            'message'       => $result['message'],
            'results'       => $result['results'] ?? null,
            'issues'        => $this->groupIssues($result['warnings'] ?? []),
            'completed_at'  => now(),
        ], $log);
    }

    /**
     * "Hadith #5: no English text" for 3,000 hadiths becomes one reason with a count and the first numbers.
     * "Page 3: ...", 'Collection "Name": ...' and 'Book "bukhari 65": ...' are grouped the same way.
     *
     * @param  string[]  $warnings
     * @return array<int, array{reason:string, unit:?string, count:int, refs:string[]}>
     */
    private function groupIssues(array $warnings): array
    {
        $issues = [];

        foreach ($warnings as $warning) {
            $hasRef = preg_match('/^(Hadith #|Page |Collection "|Book ")([^":]+)"?: /', $warning, $match);
            $reason = ucfirst($hasRef ? substr($warning, strlen($match[0])) : $warning);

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
