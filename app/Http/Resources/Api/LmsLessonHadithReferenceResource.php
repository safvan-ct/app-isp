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

        return [
            'id'            => $this->id,
            'book'          => $bookTranslation?->name ?? $this->hadithVerse?->book?->name,
            'hadith_number' => $this->hadithVerse?->hadith_number,
            'verse_no'      => $this->verse_no,
        ];
    }
}
