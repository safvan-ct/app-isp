<?php
namespace App\Repository\Hadith;

use App\Models\HadithBook;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class HadithBookRepository implements HadithBookInterface
{
    public function __construct(
        protected HadithCollectionInterface $hadithCollectionRepository
    ) {}

    public function dataTable(): Builder
    {
        return HadithBook::select('id', 'hadith_collection_id', 'number', 'name', 'slug', 'hadith_start', 'hadith_end', 'chapter_count', 'hadith_count', 'imported_hadith_count', 'priority', 'is_active');
    }

    public function find(int | string $id): ?HadithBook
    {
        return HadithBook::find($id);
    }

    public function findBySlug(string $slug): ?HadithBook
    {
        return HadithBook::where('slug', $slug)->first();
    }

    public function update(array $data, HadithBook $book): bool
    {
        return $book->update($data);
    }

    public function status(HadithBook | string $book): bool
    {
        if (! $book instanceof HadithBook) {
            $book = HadithBook::findOrFail($book);
        }

        // Hidden by an import: from now on staff decide, and imports leave it alone.
        return $book->update(['is_active' => ! $book->is_active] + ($book->auto_hidden ? ['auto_hidden' => false] : []));
    }

    public function resetCounts(?int $bookId = null): array
    {
        $shown = 0;
        $books = HadithBook::query()
            ->when($bookId, fn($q) => $q->where('id', $bookId))
            ->get(['id', 'hadith_collection_id']);

        foreach ($books->groupBy('hadith_collection_id') as $collectionId => $ofCollection) {
            $this->hadithCollectionRepository->refreshStats($collectionId, $ofCollection->modelKeys());
            $shown += $this->hadithCollectionRepository->showFilled($collectionId, $ofCollection->modelKeys());
        }

        return ['books' => $books->count(), 'shown' => $shown];
    }

    public function getByCollection(?int $collectionId): Collection
    {
        return HadithBook::where('hadith_collection_id', $collectionId)->withCount('verses')->orderBy('priority')->orderBy('id')->get();
    }

    public function getOptions(): Collection
    {
        return HadithBook::select('id', 'hadith_collection_id', 'number', 'name')
            ->with('collection:id,type,name,has_chapters')
            ->orderBy('hadith_collection_id')
            ->orderBy('priority')
            ->orderBy('id')
            ->get();
    }

    public function getWithTranslations(): Collection
    {
        return HadithBook::select('id', 'hadith_collection_id', 'name', 'slug', 'chapter_count', 'hadith_count', 'imported_hadith_count')
            ->with(['translations', 'collection:id,name'])
            ->whereHas('verses', fn($q) => $q->active())
            ->active()
            ->orderBy('hadith_collection_id')
            ->orderBy('priority')
            ->orderBy('id')
            ->get();
    }

    public function getWithChapters(int | string $id): ?HadithBook
    {
        return HadithBook::select('id', 'hadith_collection_id', 'name', 'slug', 'chapter_count', 'hadith_count', 'imported_hadith_count')
            ->with([
                'translations',
                'collection:id,name',
                'chapters' => fn($q) => $q
                    ->select('id', 'hadith_book_id', 'chapter_number', 'name')
                    ->with('translations')
                    ->active()
                    ->orderBy('sort')
                    ->orderBy('id'),
            ])
            ->active()
            ->find($id);
    }

    public function getPaginatedWithFilters(array $filters, int $perPage): CursorPaginator
    {
        $query = HadithBook::query()
            ->select('id', 'hadith_collection_id', 'number', 'name', 'slug', 'hadith_start', 'hadith_end', 'chapter_count', 'hadith_count', 'imported_hadith_count', 'priority', 'is_active');

        // Filter by active status (defaults to true)
        $active = isset($filters['active']) ? filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN) : true;
        $query->where('is_active', $active);

        // Filter by book name (matches book name, translation name, or name_romanized)
        if (! empty($filters['book_name'])) {
            $name = $filters['book_name'];
            $query->where(function ($q) use ($name) {
                $q->where('name', 'like', '%' . $name . '%')
                    ->orWhereHas('translations', function ($tq) use ($name) {
                        $tq->where('name', 'like', '%' . $name . '%')
                            ->orWhere('name_romanized', 'like', '%' . $name . '%');
                    });
            });
        }

        // Only the books of active collections with this slug, this type or both
        if (! empty($filters['collection']) || ! empty($filters['type'])) {
            $query->whereHas('collection', fn($q) => $q
                ->active()
                ->when($filters['collection'] ?? null, fn($q, $slug) => $q->where('slug', $slug))
                ->when($filters['type'] ?? null, fn($q, $type) => $q->where('type', $type)));
        }

        $query->with('collection:id,type,slug,name');

        // Eager load translations (excluding created_at, updated_at, created_by).
        // Books without the requested language stay in the list.
        $query->with(['translations' => function ($q) use ($filters) {
            $q->select('id', 'hadith_book_id', 'lang', 'name', 'name_romanized', 'chapter_count_romanized', 'hadith_count_romanized', 'description', 'is_active');

            // If a specific language is filtered, only load that translation
            if (! empty($filters['translation'])) {
                $q->where('lang', $filters['translation']);
            }

            $q->where('is_active', true);
        }]);

        // Priorities repeat between collections: without the other columns the cursor would skip books.
        return $query->orderBy('hadith_collection_id')->orderBy('priority')->orderBy('id')->cursorPaginate($perPage);
    }

    public function getBySlugWithActiveTranslation(string $slug, ?string $lang = null): HadithBook
    {
        return HadithBook::where('slug', $slug)
            ->active()
            ->with(['collection:id,type,slug,name', 'translations' => function ($q) use ($lang) {
                $q->select('id', 'hadith_book_id', 'lang', 'name', 'name_romanized', 'chapter_count_romanized', 'hadith_count_romanized', 'description', 'is_active')
                    ->when($lang, function ($query) use ($lang) {
                        $query->where('lang', $lang);
                    })
                    ->where('is_active', true);
            }])
            ->firstOrFail();
    }
}
