<?php
namespace App\Repository\Hadith;

use App\Models\HadithBookTranslation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class HadithBookTranslationRepository implements HadithBookTranslationInterface
{
    public function dataTable(int | string | null $bookId): Builder
    {
        return HadithBookTranslation::query()
            ->where('hadith_book_id', $bookId)
            ->select(['id', 'hadith_book_id', 'lang', 'name', 'name_romanized', 'writer', 'writer_romanized', 'life_span_romanized', 'status_romanized', 'description', 'is_active']);
    }

    public function find(int | string $id): ?HadithBookTranslation
    {
        return HadithBookTranslation::find($id);
    }

    public function store(array $data): HadithBookTranslation
    {
        return HadithBookTranslation::create($data);
    }

    public function update(array $data, HadithBookTranslation $translation): bool
    {
        return $translation->update($data);
    }

    public function status(HadithBookTranslation | string $translation): bool
    {
        if (! $translation instanceof HadithBookTranslation) {
            $translation = HadithBookTranslation::findOrFail($translation);
        }

        return $translation->update(['is_active' => ! $translation->is_active]);
    }

    public function getBooks(?string $name, string $lang = 'en'): Collection
    {
        return HadithBookTranslation::select(['hadith_book_id', 'name'])
            ->when($name, fn($q) => $q->where('name', 'like', '%' . $name . '%'))
            ->lang($lang)
            ->active()
            ->get();
    }
}
