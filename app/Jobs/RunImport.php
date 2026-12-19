<?php
namespace App\Jobs;

use App\Enums\ImportType;
use App\Models\ImportLog;
use App\Services\HadithChapterImportService;
use App\Services\ImportLogService;
use App\Services\HadithVerseImportService;
use App\Services\QuranVerseImportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use LogicException;
use Throwable;

/**
 * One step of an import of hadith chapters, hadiths or Quran verses. What to import is in its import log.
 *
 * A step works for a few minutes and then queues the next one, so that shared hosting does not cut it off. If that happens
 * anyway, the queue repeats the step after "retry_after", and it skips what is done.
 */
class RunImport implements ShouldQueue
{
    use Queueable;

    /** Starts the worker that runs this job. Big books need the memory. */
    public const WORKER_COMMAND = 'php artisan queue:work --timeout=0 --memory=512';

    /** Only one step of an import at a time. Below "retry_after" in config/queue.php, so a step that was cut off can be repeated. */
    public const LOCK_SECONDS = 1100;

    /** How often a step may be cut off. */
    public int $tries = 3;

    /** An error is not a cut-off: importing again is for staff to decide. */
    public int $maxExceptions = 1;

    public int $timeout = self::LOCK_SECONDS;

    public function __construct(public int $logId)
    {}

    public function handle(): void
    {
        if (ini_get('memory_limit') !== '-1') {
            ini_set('memory_limit', '512M');
        }

        $hasMore = Cache::lock("import-{$this->logId}", self::LOCK_SECONDS)->get(fn() => $this->step());

        if ($hasMore) {
            self::dispatch($this->logId);
        }
    }

    /** @return bool Whether there is work left for a next step */
    private function step(): bool
    {
        $log = ImportLog::findOrFail($this->logId);

        if (! $log->isOpen()) {
            return false;
        }

        $service = match ($log->type) {
            ImportType::CHAPTERS     => app(HadithChapterImportService::class),
            ImportType::VERSES       => app(HadithVerseImportService::class),
            ImportType::QURAN_VERSES => app(QuranVerseImportService::class),
            default                  => throw new LogicException("Imports of {$log->type->value} do not run in the background."),
        };

        return $service->perform($log) === null;
    }

    public function failed(?Throwable $e): void
    {
        if ($log = ImportLog::find($this->logId)) {
            app(ImportLogService::class)->crashed($log, $e);
        }
    }
}
