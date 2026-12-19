<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HadithCollectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'type'             => $this->type,
            'slug'             => $this->slug,
            'name'             => $this->name,
            'writer'           => $this->writer,
            'has_books'        => $this->has_books,
            'has_chapters'     => $this->has_chapters,
            'total_hadith'     => $this->total_hadith,
            'available_hadith' => $this->available_hadith,
            'book_count'       => $this->books_count,
            'translations'     => HadithCollectionTranslationResource::collection($this->whenLoaded('translations')),
        ];
    }
}
