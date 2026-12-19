<?php
namespace App\Repository\Quran;

use App\Models\QuranChapter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class QuranChapterRepository implements QuranChapterInterface
{
    public function dataTable(): Builder
    {
        return QuranChapter::select('id', 'name', 'revelation', 'no_of_verses', 'is_active');
    }

    public function find(int | string $id): ?QuranChapter
    {
        return QuranChapter::find($id);
    }

    public function update(array $data, QuranChapter $chapter): bool
    {
        return $chapter->update($data);
    }

    public function status(QuranChapter | string $chapter): bool
    {
        if (! $chapter instanceof QuranChapter) {
            $chapter = QuranChapter::findOrFail($chapter);
        }

        return $chapter->update(['is_active' => ! $chapter->is_active]);
    }

    public function getAll(): Collection
    {
        return QuranChapter::select('id', 'name')
            ->active()
            ->get();
    }

    public function getWithTranslations(): Collection
    {
        return QuranChapter::select('id', 'name', 'no_of_verses', 'revelation')
            ->with('translations')
            ->active()
            ->get();
    }

    public function getWithVerses(int | string $id): ?QuranChapter
    {
        return QuranChapter::select('id', 'name', 'no_of_verses', 'revelation')
            ->with([
                'translations',
                'verses' => fn($q) => $q
                    ->select('id', 'quran_chapter_id', 'number_in_chapter', 'text')
                    ->with('translations')
                    ->active(),
            ])
            ->whereHas('verses', fn($q) => $q->active())
            ->active()
            ->find($id);
    }

    public function getPaginatedChaptersWithFilters(array $filters, int $perPage): array
    {
        $query = QuranChapter::query()
            ->select('id', 'slug', 'name', 'revelation', 'no_of_verses', 'juz', 'is_active');

        // Filter by active status (defaults to true)
        $active = isset($filters['active']) ? filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN) : true;
        $query->where('is_active', $active);

        // Filter by chapter name (matches name, name_tr, or translation name)
        if (! empty($filters['chapter_name'])) {
            $name = $filters['chapter_name'];
            $query->where(function ($q) use ($name) {
                $q->where('name', 'like', '%' . $name . '%')
                    ->orWhereHas('translations', function ($tq) use ($name) {
                        $tq->where('name', 'like', '%' . $name . '%')
                            ->orWhere('name_tr', 'like', '%' . $name . '%');
                    });
            });
        }

        // Eager load translations. Chapters without the requested language stay in the list.
        $query->with(['translations' => function ($q) use ($filters) {
            $q->select('id', 'quran_chapter_id', 'lang', 'name', 'name_tr', 'revelation_romanized', 'no_of_verses_romanized', 'juz_romanized', 'direction', 'is_active');

            if (! empty($filters['translation'])) {
                $q->where('lang', $filters['translation']);
            }

            $q->where('is_active', true);
        }]);

        // Calculate counts for Meccan and Medinan matching the query
        $meccanCount  = (clone $query)->whereIn('revelation', ['Meccan', 'meccan'])->count();
        $medinanCount = (clone $query)->whereIn('revelation', ['Medinan', 'medinan'])->count();

        // Filter by revelation place/type
        if (! empty($filters['revelation'])) {
            $rev = strtolower($filters['revelation']);
            if ($rev === 'mecca' || $rev === 'meccan') {
                $query->whereIn('revelation', ['Meccan', 'meccan']);
            } elseif ($rev === 'median' || $rev === 'medinan') {
                $query->whereIn('revelation', ['Medinan', 'medinan']);
            }
        }

        // Check if all results are requested (no pagination)
        $all = isset($filters['all']) ? filter_var($filters['all'], FILTER_VALIDATE_BOOLEAN) : false;

        if ($all) {
            $chapters = $query->orderBy('id', 'asc')->get();
        } else {
            $chapters = $query->orderBy('id', 'asc')->cursorPaginate($perPage);
        }

        return [
            'chapters'      => $chapters,
            'meccan_count'  => $meccanCount,
            'medinan_count' => $medinanCount,
        ];
    }

    public function getBySlug(string $slug, ?string $lang = null): QuranChapter
    {
        return QuranChapter::where('slug', $slug)
            ->active()
            ->with([
                'translations' => function ($q) use ($lang) {
                    $q->select('id', 'quran_chapter_id', 'lang', 'name', 'name_tr', 'revelation_romanized', 'no_of_verses_romanized', 'juz_romanized', 'direction', 'is_active')
                        ->when($lang, fn($q) => $q->where('lang', $lang))
                        ->where('is_active', true);
                },
            ])
            ->firstOrFail();
    }
}
