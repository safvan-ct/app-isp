<?php
namespace App\Http\Controllers\Cms;

use App\Enums\ImportSource;
use App\Enums\ImportStatus;
use App\Enums\ImportType;
use App\Http\Controllers\Controller;
use App\Jobs\RunImport;
use App\Repository\Hadith\HadithCollectionInterface;
use App\Repository\ImportLog\ImportLogInterface;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;

class ImportLogController extends Controller implements HasMiddleware
{
    public function __construct(
        protected ImportLogInterface $importLogRepository,
        protected HadithCollectionInterface $hadithCollectionRepository,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view import-logs'), only: ['index']),
        ];
    }

    public function index(Request $request): View
    {
        $filters = array_filter($request->only('type', 'source', 'status', 'search'), 'is_string');

        return view('cms.import-log', [
            'logs'      => $this->importLogRepository->paginateForCms($filters),
            'stats'     => $this->importLogRepository->getStats(),
            'collections' => $this->hadithCollectionRepository->getOptions(),
            'latestIds' => $this->importLogRepository->latestIds(),
            'filters'   => $filters,
            'workerCommand' => $this->importLogRepository->isWorkerMissing() ? RunImport::WORKER_COMMAND : null,
            'types'     => ImportType::cases(),
            'sources'   => ImportSource::cases(),
            'statuses'  => ImportStatus::cases(),
        ]);
    }
}
