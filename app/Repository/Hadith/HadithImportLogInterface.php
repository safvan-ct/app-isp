<?php
namespace App\Repository\Hadith;

use App\Enums\HadithImportType;
use App\Models\HadithImportLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface HadithImportLogInterface
{
    public function store(array $data): HadithImportLog;
    public function update(array $data, HadithImportLog $log): bool;

    /** Last run for exactly this book and chapter (null chapter = the whole book). */
    public function latestForBook(HadithImportType $type, int $bookId, ?int $chapterId): ?HadithImportLog;

    /** @param array{type?:string, source?:string, status?:string, search?:string} $filters */
    public function paginateForCms(array $filters, int $perPage = 20): LengthAwarePaginator;

    /** @return array{total:int, completed:int, attention:int, last:?HadithImportLog} */
    public function getStats(): array;

    /**
     * Ids of the newest run of each import. An older run needs no action any more.
     *
     * @return int[]
     */
    public function latestIds(): array;
}
