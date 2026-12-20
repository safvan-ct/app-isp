<?php
namespace App\Repository\ImportLog;

use App\Enums\ImportSource;
use App\Enums\ImportType;
use App\Models\ImportLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ImportLogInterface
{
    public function store(array $data): ImportLog;
    public function find(int $id): ?ImportLog;
    public function update(array $data, ImportLog $log): bool;
    public function destroy(ImportLog $log): bool;

    /** The import of this kind and source that is waiting or running now. */
    public function findBusy(ImportType $type, ImportSource $source): ?ImportLog;

    /** Is any import of this source waiting or running now? */
    public function isSourceBusy(ImportSource $source): bool;

    /** An import has waited for more than a minute and nothing is running: the queue worker is probably off. */
    public function isWorkerMissing(): bool;

    /**
     * Collections whose books (BOOKS), or whose chapters or hadiths of every book (CHAPTERS, VERSES), were imported without errors.
     * What is still missing after that does not exist at the source.
     *
     * @return int[]
     */
    public function finishedCollectionIds(ImportType $type): array;

    /** @return int[] Books of one collection whose chapters or hadiths were imported one by one, without errors. */
    public function finishedBookIds(ImportType $type, int $collectionId): array;

    /** @param array{type?:string, source?:string, status?:string, search?:string} $filters */
    public function paginateForCms(array $filters, int $perPage = 20): LengthAwarePaginator;

    /** @return array{total:int, completed:int, attention:int, last:?ImportLog} */
    public function getStats(): array;

    /**
     * Ids of the newest run of each import. An older run needs no action any more.
     *
     * @return int[]
     */
    public function latestIds(): array;
}
