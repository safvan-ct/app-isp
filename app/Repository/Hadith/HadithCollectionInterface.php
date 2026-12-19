<?php
namespace App\Repository\Hadith;

use App\Models\HadithCollection;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Collection;

interface HadithCollectionInterface
{
    public function find(int | string $id): ?HadithCollection;
    public function store(array $data): HadithCollection;
    public function update(array $data, HadithCollection $collection): bool;
    public function status(HadithCollection | string $collection): bool;

    /** Every collection, active or not, with books_count, books_with_chapters_count and chapters_total. */
    public function getAllWithBookCount(): Collection;

    /** Id, type and name of every collection, for pickers and filters. */
    public function getOptions(): Collection;

    // API
    public function getPaginatedWithFilters(array $filters, int $perPage): CursorPaginator;
}
