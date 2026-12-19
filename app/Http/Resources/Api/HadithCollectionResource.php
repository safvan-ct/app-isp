<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HadithCollectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'name'         => $this->name,
            'slug'         => $this->slug,
            'book_count'   => $this->books_count,
            'translations' => HadithCollectionTranslationResource::collection($this->whenLoaded('translations')),
        ];
    }
}
