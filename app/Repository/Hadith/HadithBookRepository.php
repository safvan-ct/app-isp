<?php
namespace App\Repository\Hadith;

use App\Models\HadithBook;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class HadithBookRepository implements HadithBookInterface
{
    public function dataTable(): Builder
    {
        return HadithBook::select('id', 'name', 'slug', 'abbreviation', 'writer', 'status', 'group', 'hadith_collection_id', 'life_span', 'chapter_count', 'hadith_count', 'priority', 'is_active');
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

        return $book->update(['is_active' => ! $book->is_active]);
    }

    public function resetCounts(?int $bookId = null): int
    {
        $books = HadithBook::query()
            ->when($bookId, fn($q) => $q->where('id', $bookId))
            ->withCount(['chapters', 'verses'])
            ->get();

        foreach ($books as $book) {
            $book->update([
                'chapter_count' => $book->chapters_count,
                'hadith_count'  => $book->verses_count,
            ]);
        }

        return $books->count();
    }

    public function getAllByPriority(): Collection
    {
        return HadithBook::with('collection:id,type,name')->orderBy('priority', 'asc')->get();
    }

    public function getOptions(): Collection
    {
        return HadithBook::select('id', 'name')->with('translations')->get();
    }

    public function getWithTranslations(): Collection
    {
        return HadithBook::select('id', 'name', 'slug', 'writer', 'life_span', 'chapter_count', 'hadith_count')
            ->with('translations')
            ->active()
            ->get();
    }

    public function getWithChapters(int | string $id): ?HadithBook
    {
        return HadithBook::select('id', 'name', 'slug', 'writer', 'life_span', 'chapter_count', 'hadith_count')
            ->with([
                'translations',
                'chapters' => fn($q) => $q
                    ->select('id', 'hadith_book_id', 'chapter_number', 'name')
                    ->with('translations')
                    ->active(),
            ])
            ->active()
            ->find($id);
    }

    public function getPaginatedWithFilters(array $filters, int $perPage): CursorPaginator
    {
        $query = HadithBook::query()
            ->select('id', 'name', 'slug', 'abbreviation', 'writer', 'status', 'group', 'hadith_collection_id', 'life_span', 'chapter_count', 'hadith_count', 'priority', 'is_active');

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

        // Only the books of one active collection
        if (! empty($filters['collection'])) {
            $query->whereHas('collection', fn($q) => $q->active()->where('slug', $filters['collection']));
        }

        $query->with('collection:id,type,slug,name');

        // Eager load translations (excluding created_at, updated_at, created_by).
        // Books without the requested language stay in the list.
        $query->with(['translations' => function ($q) use ($filters) {
            $q->select('id', 'hadith_book_id', 'lang', 'name', 'name_romanized', 'writer', 'writer_romanized', 'status_romanized', 'life_span_romanized', 'chapter_count_romanized', 'hadith_count_romanized', 'description', 'is_active');

            // If a specific language is filtered, only load that translation
            if (! empty($filters['translation'])) {
                $q->where('lang', $filters['translation']);
            }

            $q->where('is_active', true);
        }]);

        return $query->orderBy('priority', 'asc')->cursorPaginate($perPage);
    }

    public function getBySlugWithActiveTranslation(string $slug, ?string $lang = null): HadithBook
    {
        return HadithBook::where('slug', $slug)
            ->active()
            ->with(['collection:id,type,slug,name', 'translations' => function ($q) use ($lang) {
                $q->select('id', 'hadith_book_id', 'lang', 'name', 'name_romanized', 'writer', 'writer_romanized', 'status_romanized', 'life_span_romanized', 'chapter_count_romanized', 'hadith_count_romanized', 'description', 'is_active')
                    ->when($lang, function ($query) use ($lang) {
                        $query->where('lang', $lang);
                    })
                    ->where('is_active', true);
            }])
            ->firstOrFail();
    }
}
