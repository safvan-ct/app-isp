<?php
namespace App\Http\Controllers\Cms;

use App\Enums\HadithCollectionType;
use App\Enums\HadithImportStatus;
use App\Enums\HadithImportType;
use App\Http\Controllers\Controller;
use App\Jobs\ImportHadithParts;
use App\Repository\Hadith\HadithImportLogInterface;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;

class HadithImportLogController extends Controller implements HasMiddleware
{
    public function __construct(
        protected HadithImportLogInterface $hadithImportLogRepository
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view hadith-import-logs'), only: ['index']),
        ];
    }

    public function index(Request $request): View
    {
        $filters = array_filter($request->only('type', 'source', 'status', 'search'), 'is_string');

        return view('cms.hadith.import-log', [
            'logs'      => $this->hadithImportLogRepository->paginateForCms($filters),
            'stats'     => $this->hadithImportLogRepository->getStats(),
            'latestIds' => $this->hadithImportLogRepository->latestIds(),
            'filters'   => $filters,
            'workerCommand' => $this->hadithImportLogRepository->isWorkerMissing() ? ImportHadithParts::WORKER_COMMAND : null,
            'types'     => HadithImportType::cases(),
            'sources'   => HadithCollectionType::cases(),
            'statuses'  => HadithImportStatus::cases(),
        ]);
    }
}
