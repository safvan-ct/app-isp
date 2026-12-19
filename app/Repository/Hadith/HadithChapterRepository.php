<?php
namespace App\Repository\Hadith;

use App\Models\HadithBook;
use App\Models\HadithChapter;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class HadithChapterRepository implements HadithChapterInterface
{
    public function dataTable(int | string | null $bookId): Builder
    {
        return HadithChapter::query()->where('hadith_book_id', $bookId);
    }

    public function find(int | string $id): ?HadithChapter
    {
        return HadithChapter::find($id);
    }

    public function update(array $data, HadithChapter $chapter): bool
    {
        return $chapter->update($data);
    }

    public function status(HadithChapter | string $chapter): bool
    {
        if (! $chapter instanceof HadithChapter) {
            $chapter = HadithChapter::findOrFail($chapter);
        }

        return $chapter->update(['is_active' => ! $chapter->is_active]);
    }

    public function resetCounts(?int $chapterId = null, ?int $bookId = null): int
    {
        $chapters = HadithChapter::query()
            ->when($chapterId, fn($q) => $q->where('id', $chapterId))
            ->when(! $chapterId && $bookId, fn($q) => $q->where('hadith_book_id', $bookId))
            ->withCount('verses')
            ->get();

        foreach ($chapters as $chapter) {
            $chapter->update(['hadith_count' => $chapter->verses_count]);
        }

        return $chapters->count();
    }

    public function getStats(array $filters = []): array
    {
        $query = $this->forCms($filters);

        return [
            'total_chapters'  => (clone $query)->count(),
            'active_chapters' => (clone $query)->active()->count(),
            'total_hadiths'   => (clone $query)->sum('hadith_count'),
            'books'           => (clone $query)->distinct()->count('hadith_book_id'),
            'without_english' => (clone $query)->whereDoesntHave('translations', fn($q) => $q->where('lang', 'en'))->count(),
        ];
    }

    public function paginateForCms(array $filters, int $perPage): LengthAwarePaginator
    {
        // Chapters of several books: one book after the other.
        return $this->forCms($filters)
            ->with(['book.collection:id,name', 'translations'])
            ->when($filters['status'] ?? null, fn($q, $status) => $q->where('is_active', $status === 'active'))
            ->orderBy('hadith_book_id')
            ->orderBy('sort')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    private function forCms(array $filters): Builder
    {
        return HadithChapter::query()
            ->when($filters['collection_id'] ?? null, fn($q, $id) => $q->whereHas('book', fn($q) => $q->where('hadith_collection_id', $id)))
            ->when($filters['book_id'] ?? null, fn($q, $id) => $q->where('hadith_book_id', $id))
            ->when($filters['search'] ?? null, fn($q, $search) => $q->where(fn($q) => $q
                ->where('chapter_number', $search)
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhereHas('translations', fn($q) => $q->where('name', 'like', "%{$search}%"))));
    }

    public function getByBook(int | string $bookId): Collection
    {
        return HadithChapter::select('id', 'hadith_book_id', 'chapter_number', 'name')
            ->where('hadith_book_id', $bookId)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }

    public function getWithAll(int | string $id, int | string | null $hadithNumber = null): ?HadithChapter
    {
        return HadithChapter::select('id', 'hadith_book_id', 'name', 'chapter_number')
            ->with([
                'translations',
                'verses' => fn($q) => $q
                    ->select('id', 'hadith_chapter_id', 'chapter_number', 'hadith_number', 'heading', 'text', 'volume', 'status')
                    ->with('translations')
                    ->when($hadithNumber, fn($q) => $q->where('hadith_number', $hadithNumber))
                    ->active(),

                'book'   => fn($q)   => $q
                    ->select('id', 'name', 'slug', 'hadith_collection_id', 'hadith_count', 'chapter_count')
                    ->with(['translations', 'collection:id,name'])
                    ->active(),
            ])
            ->whereHas('verses', fn($q) => $q->active()->when($hadithNumber, fn($q) => $q->where('hadith_number', $hadithNumber)))
            ->active()
            ->find($id);
    }

    public function getChapters(int | string | null $bookId, ?string $name = null): Collection
    {
        return HadithChapter::select(['id', 'chapter_number', 'name'])
            ->with([
                'translations' => fn($q) => $q
                    ->select(['id', 'hadith_chapter_id', 'name'])
                    ->when(! empty($name) && ! is_numeric($name), fn($q) => $q->where('name', 'like', '%' . $name . '%'))
                    ->active()
                    ->lang('en'),
            ])
            ->when(! empty($name), function ($q) use ($name) {
                $q->where(function ($query) use ($name) {
                    $query->whereHas('translations', fn($q) => $q->where('name', 'like', '%' . $name . '%'));

                    if (is_numeric($name)) {
                        $query->orWhere('chapter_number', $name);
                    }
                });
            })
            ->where('hadith_book_id', $bookId)
            ->active()
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }

    public function getPaginatedChaptersWithFilters(HadithBook $book, array $filters, int $perPage): CursorPaginator | Collection
    {
        $query = HadithChapter::query()
            ->select('id', 'hadith_book_id', 'chapter_number', 'slug', 'name', 'hadith_count', 'sort', 'is_active')
            ->where('hadith_book_id', $book->id);

        // Filter by active status (defaults to true)
        $active = isset($filters['active']) ? filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN) : true;
        $query->where('is_active', $active);

        // Filter by chapter name (matches chapter name, translation name, name_romanized, or chapter number)
        if (! empty($filters['chapter_name'])) {
            $name = $filters['chapter_name'];
            $query->where(function ($q) use ($name) {
                $q->where('name', 'like', '%' . $name . '%')
                    ->orWhereHas('translations', function ($tq) use ($name) {
                        $tq->where('name', 'like', '%' . $name . '%')
                            ->orWhere('name_romanized', 'like', '%' . $name . '%');
                    });

                if (is_numeric($name)) {
                    $q->orWhere('chapter_number', $name);
                }
            });
        }

        // Eager load translations (excluding created_at, updated_at, created_by).
        // Chapters without the requested language stay in the list.
        $query->with(['translations' => function ($q) use ($filters) {
            $q->select('id', 'hadith_chapter_id', 'lang', 'name', 'name_romanized', 'description', 'hadith_count_romanized', 'is_active');

            // If a specific language is filtered, only load that translation
            if (! empty($filters['translation'])) {
                $q->where('lang', $filters['translation']);
            }

            $q->where('is_active', true);
        }]);

        // Check if all results are requested (no pagination)
        $all = isset($filters['all']) ? filter_var($filters['all'], FILTER_VALIDATE_BOOLEAN) : false;

        if ($all) {
            return $query->orderBy('sort')->orderBy('id')->get();
        }

        return $query->orderBy('sort')->orderBy('id')->cursorPaginate($perPage);
    }

    public function getBySlugAndBook(string $slug, HadithBook $book, ?string $lang = null): HadithChapter
    {
        return HadithChapter::where('hadith_book_id', $book->id)
            ->where('slug', $slug)
            ->active()
            ->with([
                'translations' => function ($q) use ($lang) {
                    $q->select('id', 'hadith_chapter_id', 'lang', 'name', 'name_romanized', 'description', 'hadith_count_romanized', 'is_active')
                        ->when($lang, fn($q) => $q->where('lang', $lang))
                        ->where('is_active', true);
                },
            ])
            ->firstOrFail();
    }
}
