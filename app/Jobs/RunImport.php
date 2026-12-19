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
use LogicException;
use Throwable;

/** Runs one import of hadith chapters, hadiths or Quran verses. What to import is in its import log. */
class RunImport implements ShouldQueue
{
    use Queueable;

    /** Starts the worker that runs this job. Big collections need the memory. */
    public const WORKER_COMMAND = 'php artisan queue:work --timeout=0 --memory=512';

    /** Importing again is for staff to decide. */
    public int $tries = 1;

    /** Three hours. Keep "retry_after" in config/queue.php above it, or a second worker starts the same import. */
    public int $timeout = 10800;

    public function __construct(public int $logId)
    {}

    public function handle(): void
    {
        if (ini_get('memory_limit') !== '-1') {
            ini_set('memory_limit', '512M');
        }

        $log = ImportLog::findOrFail($this->logId);

        $service = match ($log->type) {
            ImportType::CHAPTERS     => app(HadithChapterImportService::class),
            ImportType::VERSES       => app(HadithVerseImportService::class),
            ImportType::QURAN_VERSES => app(QuranVerseImportService::class),
            default                  => throw new LogicException("Imports of {$log->type->value} do not run in the background."),
        };

        $service->perform($log);
    }

    public function failed(?Throwable $e): void
    {
        if ($log = ImportLog::find($this->logId)) {
            app(ImportLogService::class)->crashed($log, $e);
        }
    }
}
