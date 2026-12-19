<?php
namespace App\Repository\Hadith;

use App\Models\HadithCollection;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Collection;

class HadithCollectionRepository implements HadithCollectionInterface
{
    public function find(int | string $id): ?HadithCollection
    {
        return HadithCollection::find($id);
    }

    public function store(array $data): HadithCollection
    {
        $data['priority'] ??= (HadithCollection::max('priority') ?? 0) + 1;

        return HadithCollection::create($data);
    }

    public function update(array $data, HadithCollection $collection): bool
    {
        return $collection->update($data);
    }

    public function status(HadithCollection | string $collection): bool
    {
        if (! $collection instanceof HadithCollection) {
            $collection = HadithCollection::findOrFail($collection);
        }

        return $collection->update(['is_active' => ! $collection->is_active]);
    }

    public function getAllWithTotals(): Collection
    {
        return HadithCollection::query()
            ->withCount('books')
            ->withSum('books', 'chapter_count')
            ->withSum('books', 'hadith_count')
            ->orderBy('priority')
            ->orderBy('id')
            ->get();
    }

    public function getOptions(): Collection
    {
        return HadithCollection::select('id', 'name')->orderBy('priority')->orderBy('id')->get();
    }

    public function getPaginatedWithFilters(array $filters, int $perPage): CursorPaginator
    {
        return HadithCollection::query()
            ->select('id', 'name', 'slug', 'priority')
            ->active()
            ->withCount(['books' => fn($q) => $q->active()])
            // Collections without the requested language stay in the list.
            ->with(['translations' => function ($q) use ($filters) {
                $q->select('id', 'hadith_collection_id', 'lang', 'name', 'name_romanized', 'description')
                    ->when($filters['translation'] ?? null, fn($q, $lang) => $q->where('lang', $lang));
            }])
            ->orderBy('priority')
            ->orderBy('id')
            ->cursorPaginate($perPage);
    }
}
