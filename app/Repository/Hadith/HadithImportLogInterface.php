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

    /**
     * Collections whose books (BOOKS) or whose chapters of every book (CHAPTERS) were imported without errors.
     * What is still missing after that does not exist at the source.
     *
     * @return int[]
     */
    public function finishedCollectionIds(HadithImportType $type): array;

    /** @return int[] Books of one collection whose chapters were imported one by one, without errors. */
    public function finishedBookIds(int $collectionId): array;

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
