<?php
namespace App\Repository\Hadith;

use App\Enums\HadithCollectionType;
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
        $data['type'] ??= HadithCollectionType::OTHER;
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

    public function getAllWithBookCount(): Collection
    {
        return HadithCollection::query()
            ->withCount(['books', 'books as books_with_chapters_count' => fn($q) => $q->where('chapter_count', '>', 0), 'books as books_with_hadiths_count' => fn($q) => $q->whereHas('verses')])
            ->withSum('books as chapters_total', 'chapter_count')
            ->orderBy('priority')
            ->orderBy('id')
            ->get();
    }

    public function getOptions(): Collection
    {
        return HadithCollection::select('id', 'type', 'name', 'has_chapters')->withCount('books')->orderBy('priority')->orderBy('id')->get();
    }

    public function getPaginatedWithFilters(array $filters, int $perPage): CursorPaginator
    {
        return HadithCollection::query()
            ->select('id', 'type', 'slug', 'name', 'writer', 'has_books', 'has_chapters', 'total_hadith', 'available_hadith', 'priority')
            ->active()
            ->when($filters['type'] ?? null, fn($q, $type) => $q->where('type', $type))
            ->withCount(['books' => fn($q) => $q->active()])
            // Collections without the requested language stay in the list.
            ->with(['translations' => function ($q) use ($filters) {
                $q->select('id', 'hadith_collection_id', 'lang', 'name', 'name_romanized', 'writer', 'description')
                    ->when($filters['translation'] ?? null, fn($q, $lang) => $q->where('lang', $lang));
            }])
            ->orderBy('priority')
            ->orderBy('id')
            ->cursorPaginate($perPage);
    }
}
