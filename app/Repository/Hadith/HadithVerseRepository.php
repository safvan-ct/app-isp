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

    public function getStats(int $bookId, ?int $chapterId = null): array
    {
        $query = $this->scoped($bookId, $chapterId);
        $total = (clone $query)->count();

        return [
            'total_verses'   => $total,
            'active_verses'  => (clone $query)->active()->count(),
            'total_in_scope' => $total,
        ];
    }

    public function paginateForAdmin(int $bookId, ?int $chapterId, int $perPage): LengthAwarePaginator
    {
        return $this->scoped($bookId, $chapterId)
            ->orderBy('hadith_number', 'asc')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paginateByChapter(int $chapterId, int $perPage, int | string | null $hadithNumber = null): LengthAwarePaginator
    {
        return HadithVerse::select('id', 'hadith_book_id', 'hadith_chapter_id', 'chapter_number', 'hadith_number', 'heading', 'text', 'volume', 'status')
            ->with('translations')
            ->where('hadith_chapter_id', $chapterId)
            ->when($hadithNumber !== null, fn($q) => $q->where('hadith_number', $hadithNumber))
            ->active()
            ->paginate($perPage);
    }

    public function findByBookAndNumber(int | string $bookId, int | string $hadithNumber): ?HadithVerse
    {
        return HadithVerse::where('hadith_book_id', $bookId)->where('hadith_number', $hadithNumber)->first();
    }

    public function getReference(int $bookId, int | string $hadithNumber): Collection
    {
        return HadithVerse::select('id', 'hadith_book_id', 'hadith_chapter_id', 'chapter_number', 'hadith_number', 'heading', 'text', 'volume', 'status')
            ->with([
                'translations',
                'chapter' => fn($q) => $q->select('id', 'hadith_book_id', 'chapter_number', 'name')->with('translations'),
                'book'    => fn($q) => $q->select('id', 'name', 'slug', 'writer', 'life_span', 'hadith_count', 'chapter_count')->with('translations'),
            ])
            ->where('hadith_book_id', $bookId)
            ->where('hadith_number', $hadithNumber)
            ->active()
            ->get();
    }

    public function getVersesByChapter(int | string | null $chapterId, ?string $search = null): Collection
    {
        return HadithVerse::select(['id', 'hadith_number', 'text'])
            ->when(is_numeric($search) && $search != 0, fn($q) => $q->where('hadith_number', $search))
            ->where('hadith_chapter_id', $chapterId)
            ->active()
            ->get();
    }

    public function getPaginatedVersesWithFilters(HadithChapter $chapter, array $filters, int $perPage): CursorPaginator
    {
        $query = HadithVerse::query()
            ->select('id', 'hadith_book_id', 'hadith_chapter_id', 'chapter_number', 'hadith_number', 'heading', 'text', 'volume', 'status', 'is_active')
            ->where('hadith_chapter_id', $chapter->id);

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

        return $query->orderBy('hadith_number', 'asc')->cursorPaginate($perPage);
    }

    public function getByBookAndNumber(int $hadithNumber, HadithBook $book, ?string $lang = null): HadithVerse
    {
        return HadithVerse::where('hadith_book_id', $book->id)
            ->where('hadith_number', $hadithNumber)
            ->active()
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

    private function scoped(int $bookId, ?int $chapterId): Builder
    {
        return HadithVerse::query()
            ->where('hadith_book_id', $bookId)
            ->when($chapterId, fn($q) => $q->where('hadith_chapter_id', $chapterId));
    }
}
