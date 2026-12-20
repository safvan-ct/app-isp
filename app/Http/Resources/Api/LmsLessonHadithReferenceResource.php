<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LmsLessonHadithReferenceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $requestedLang = $request->query('translation');
        $bookTranslation = $this->hadithVerse?->book?->translations?->firstWhere('lang', $requestedLang)
            ?? $this->hadithVerse?->book?->translations?->first();
        $collection = $this->hadithVerse?->book?->collection;

        return [
            'id'            => $this->id,
            'book'          => $bookTranslation?->name ?? $this->hadithVerse?->book?->name,
            'book_slug'     => $this->hadithVerse?->book?->slug,
            'collection'    => $collection?->translations->first()?->name ?? $collection?->name,
            'hadith_id'     => $this->hadithVerse?->id,
            'hadith_number' => $this->hadithVerse?->hadith_number,
            'verse_no'      => $this->verse_no,
        ];
    }
}
