<?php
namespace App\Repository\Hadith;

use App\Models\HadithBook;
use App\Models\HadithChapter;
use App\Models\HadithVerse;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class HadithVerseRepository implements HadithVerseInterface
{
    public function dataTable(int | string | null $bookId, int | string | null $chapterId = null): Builder
    {
        return HadithVerse::select('id', 'hadith_book_id', 'hadith_chapter_id', 'chapter_number', 'hadith_number', 'heading', 'text', 'volume', 'status', 'is_active')
            ->where('hadith_book_id', $bookId)
            ->when($chapterId, fn($q) => $q->where('hadith_chapter_id', $chapterId));
    }

    public function find(int | string $id): ?HadithVerse
    {
        return HadithVerse::find($id);
    }

    public function update(array $data, HadithVerse $verse): bool
    {
        return $verse->update($data);
    }

    public function status(HadithVerse | string $verse): bool
    {
        if (! $verse instanceof HadithVerse) {
            $verse = HadithVerse::findOrFail($verse);
        }

        return $verse->update(['is_active' => ! $verse->is_active]);
    }

    public function getStats(array $filters = []): array
    {
        $query = $this->forCms($filters);

        return [
            'total_verses'    => (clone $query)->count(),
            'active_verses'   => (clone $query)->active()->count(),
            'books'           => (clone $query)->distinct()->count('hadith_book_id'),
            'without_english' => (clone $query)->whereDoesntHave('translations', fn($q) => $q->where('lang', 'en'))->count(),
        ];
    }

    public function paginateForCms(array $filters, int $perPage): LengthAwarePaginator
    {
        // Hadiths of several books: one book after the other.
        return $this->forCms($filters)
            ->with(['book:id,hadith_collection_id,number,name', 'book.collection:id,name', 'chapter:id,chapter_number,name', 'translations'])
            ->when($filters['status'] ?? null, fn($q, $status) => $q->where('is_active', $status === 'active'))
            ->orderBy('hadith_book_id')
            ->orderBy('sort')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    private function forCms(array $filters): Builder
    {
        return HadithVerse::query()
            ->when($filters['collection_id'] ?? null, fn($q, $id) => $q->whereHas('book', fn($q) => $q->where('hadith_collection_id', $id)))
            ->when($filters['book_id'] ?? null, fn($q, $id) => $q->where('hadith_book_id', $id))
            ->when($filters['chapter_id'] ?? null, fn($q, $id) => $q->where('hadith_chapter_id', $id))
            ->when($filters['search'] ?? null, fn($q, $search) => $q->where(fn($q) => $this->whereNumber($q, $search)
                // A number is looked up as a number only: inside texts it would match nearly everything.
                ->when(! ctype_digit($search), fn($q) => $q
                    ->orWhere('text', 'like', "%{$search}%")
                    ->orWhereHas('translations', fn($q) => $q->where('text', 'like', "%{$search}%")->orWhere('narrator', 'like', "%{$search}%")))));
    }

    /** "8" also finds "8 a" and "8 b". */
    private function whereNumber(Builder $query, string $number): Builder
    {
        return $query->where(fn($q) => $q
            ->where('hadith_number', $number)
            ->when(ctype_digit($number), fn($q) => $q->orWhere('hadith_number', 'like', "{$number} %")));
    }

    public function paginateForWeb(int $bookId, int $perPage, ?int $chapterId = null, ?string $number = null): LengthAwarePaginator
    {
        return HadithVerse::select('id', 'hadith_book_id', 'hadith_chapter_id', 'chapter_number', 'hadith_number', 'heading', 'text', 'volume', 'status')
            ->with(['translations', 'chapter:id,name', 'chapter.translations'])
            ->where('hadith_book_id', $bookId)
            ->when($chapterId, fn($q) => $q->where('hadith_chapter_id', $chapterId))
            ->when($number !== null, fn($q) => $this->whereNumber($q, $number))
            ->active()
            ->inVisibleChapter()
            ->orderBy('sort')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function getReference(int $bookId, string $hadithNumber): Collection
    {
        return HadithVerse::select('id', 'hadith_book_id', 'hadith_chapter_id', 'chapter_number', 'hadith_number', 'heading', 'text', 'volume', 'status')
            ->with([
                'translations',
                'chapter' => fn($q) => $q->select('id', 'hadith_book_id', 'chapter_number', 'name')->with('translations'),
                'book'    => fn($q) => $q->select('id', 'name', 'slug', 'hadith_count', 'imported_hadith_count', 'chapter_count')->with('translations'),
            ])
            ->where('hadith_book_id', $bookId)
            ->where('hadith_number', $hadithNumber)
            ->active()
            ->inVisibleChapter()
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }

    public function getVersesByChapter(int | string | null $chapterId, ?string $search = null): Collection
    {
        return HadithVerse::select(['id', 'hadith_number', 'text'])
            ->when(filled($search), fn($q) => $this->whereNumber($q, trim($search)))
            ->where('hadith_chapter_id', $chapterId)
            ->active()
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }

    public function getPaginatedVersesWithFilters(HadithBook $book, ?HadithChapter $chapter, array $filters, int $perPage): CursorPaginator
    {
        $query = HadithVerse::query()
            ->select('id', 'hadith_book_id', 'hadith_chapter_id', 'chapter_number', 'hadith_number', 'heading', 'text', 'volume', 'status', 'graded_by', 'sort', 'is_active')
            ->where('hadith_book_id', $book->id)
            ->when($chapter, fn($q) => $q->where('hadith_chapter_id', $chapter->id))
            ->inVisibleChapter();

        // Filter by active status (defaults to true)
        $active = isset($filters['active']) ? filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN) : true;
        $query->where('is_active', $active);

        // Eager load translations (excluding created_at, updated_at, created_by)
        $query->with(['translations' => function ($q) use ($filters) {
            $q->select('id', 'hadith_verse_id', 'lang', 'narrator', 'heading', 'text', 'status_romanized', 'is_active');

            // If a specific language is filtered, only load that translation
            if (! empty($filters['translation'])) {
                $q->where('lang', $filters['translation']);
            }

            $q->where('is_active', true);
        }]);

        return $query->orderBy('sort')->orderBy('id')->cursorPaginate($perPage);
    }

    public function findInCollection(string $type, string $collectionSlug, string $hadithNumber, ?string $preferredBookSlug = null): ?HadithVerse
    {
        // Ids first: the index on book and number then finds the hadith without reading the whole table.
        $bookIds = HadithBook::active()
            ->whereHas('collection', fn($q) => $q->active()->where('type', $type)->where('slug', $collectionSlug))
            ->orderBy('priority')
            ->orderBy('id')
            ->pluck('id');

        return HadithVerse::select('id', 'hadith_book_id', 'hadith_number')
            ->with('book:id,slug')
            ->whereIn('hadith_book_id', $bookIds)
            ->where(fn($q) => $this->whereNumber($q, $hadithNumber))
            ->active()
            ->inVisibleChapter()
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->sortBy([
                fn($a, $b) => ($b->hadith_number === $hadithNumber) <=> ($a->hadith_number === $hadithNumber),
                fn($a, $b) => ($b->book->slug === $preferredBookSlug) <=> ($a->book->slug === $preferredBookSlug),
                fn($a, $b) => $bookIds->search($a->hadith_book_id) <=> $bookIds->search($b->hadith_book_id),
            ])
            ->first();
    }

    public function getByBookAndNumber(string $hadithNumber, HadithBook $book, ?string $lang = null): HadithVerse
    {
        return HadithVerse::where('hadith_book_id', $book->id)
            ->where('hadith_number', $hadithNumber)
            ->active()
            ->inVisibleChapter()
            ->orderBy('sort')
            ->orderBy('id')
            ->with([
                'translations' => function ($q) use ($lang) {
                    $q->select('id', 'hadith_verse_id', 'lang', 'narrator', 'heading', 'text', 'status_romanized', 'is_active')
                        ->when(! empty($lang), fn($query) => $query->where('lang', $lang))
                        ->where('is_active', true);
                },
                'chapter'      => function ($q) use ($lang) {
                    $q->select('id', 'hadith_book_id', 'chapter_number', 'slug', 'name', 'hadith_count', 'is_active')
                        ->active()
                        ->with([
                            'translations' => function ($tQ) use ($lang) {
                                $tQ->select('id', 'hadith_chapter_id', 'lang', 'name', 'description')
                                    ->when(! empty($lang), fn($query) => $query->where('lang', $lang))
                                    ->where('is_active', true);
                            },
                        ]);
                },
            ])
            ->firstOrFail();
    }
}
