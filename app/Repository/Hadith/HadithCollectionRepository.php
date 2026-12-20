<?php
namespace App\Repository\Hadith;

use App\Enums\HadithCollectionType;
use App\Models\HadithBook;
use App\Models\HadithChapter;
use App\Models\HadithCollection;
use App\Models\LmsLessonReferenceHadith;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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

        // Hidden by an import: from now on staff decide, and imports leave it alone.
        return $collection->update(['is_active' => ! $collection->is_active] + ($collection->auto_hidden ? ['auto_hidden' => false] : []));
    }

    public function destroy(HadithCollection $collection): bool
    {
        return DB::transaction(function () use ($collection) {
            // The database deletes what belongs to the books, but it refuses a collection that still has books.
            $collection->books()->delete();

            return (bool) $collection->delete();
        });
    }

    public function countLessonReferences(HadithCollection $collection): int
    {
        return LmsLessonReferenceHadith::whereHas('hadithVerse.book', fn($q) => $q->where('hadith_collection_id', $collection->id))->count();
    }

    public function refreshStats(int $collectionId, array $bookIds = []): void
    {
        // toBase(): new numbers are no change by staff, so updated_at stays.
        HadithChapter::whereIn('hadith_book_id', $bookIds)->toBase()->update([
            'hadith_count' => DB::raw('(select count(*) from hadith_verses where hadith_verses.hadith_chapter_id = hadith_chapters.id)'),
        ]);

        HadithBook::whereIn('id', $bookIds)->toBase()->update([
            'chapter_count'         => DB::raw('(select nullif(count(*), 0) from hadith_chapters where hadith_chapters.hadith_book_id = hadith_books.id)'),
            'imported_hadith_count' => DB::raw('(select count(*) from hadith_verses where hadith_verses.hadith_book_id = hadith_books.id)'),
        ]);

        $inCollection = fn(string $table) => DB::raw(
            "(select count(*) from {$table} inner join hadith_books on hadith_books.id = {$table}.hadith_book_id where hadith_books.hadith_collection_id = hadith_collections.id)"
        );

        HadithCollection::whereKey($collectionId)->toBase()->update([
            'book_count'            => DB::raw('(select count(*) from hadith_books where hadith_books.hadith_collection_id = hadith_collections.id)'),
            'chapter_count'         => $inCollection('hadith_chapters'),
            'imported_hadith_count' => $inCollection('hadith_verses'),
        ]);
    }

    public function hideEmpty(int $collectionId, array $bookIds, bool $wholeCollection): void
    {
        $apply = function (Builder $query, string $count): void {
            $this->showWithHadiths(clone $query, $count);
            (clone $query)->where('is_active', true)->whereNull('auto_hidden')->where(fn($q) => $q->where($count, 0)->orWhereNull($count))
                ->update(['is_active' => false, 'auto_hidden' => true]);
        };

        $apply(HadithBook::whereIn('id', $bookIds), 'imported_hadith_count');
        $apply(HadithChapter::whereIn('hadith_book_id', $bookIds), 'hadith_count');

        if ($wholeCollection) {
            $apply(HadithCollection::whereKey($collectionId), 'imported_hadith_count');
        }
    }

    public function showFilled(int $collectionId, array $bookIds): int
    {
        return $this->showWithHadiths(HadithBook::whereIn('id', $bookIds), 'imported_hadith_count')
            + $this->showWithHadiths(HadithChapter::whereIn('hadith_book_id', $bookIds), 'hadith_count')
            + $this->showWithHadiths(HadithCollection::whereKey($collectionId), 'imported_hadith_count');
    }

    private function showWithHadiths(Builder $query, string $count): int
    {
        return $query->where('auto_hidden', true)->where($count, '>', 0)->update(['is_active' => true, 'auto_hidden' => null]);
    }

    public function countHiddenSince(int $collectionId, Carbon $since): array
    {
        $count = fn(Builder $query) => $query->where('auto_hidden', true)->where('updated_at', '>=', $since)->count();

        return [
            'book'       => $count(HadithBook::where('hadith_collection_id', $collectionId)),
            'chapter'    => $count(HadithChapter::whereHas('book', fn($q) => $q->where('hadith_collection_id', $collectionId))),
            'collection' => $count(HadithCollection::whereKey($collectionId)),
        ];
    }

    public function getAllWithBookCount(): Collection
    {
        return HadithCollection::query()
            ->withCount(['books', 'books as books_with_chapters_count' => fn($q) => $q->where('chapter_count', '>', 0), 'books as books_with_hadiths_count' => fn($q) => $q->whereHas('verses')])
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
