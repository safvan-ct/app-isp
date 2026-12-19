<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HadithBookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'slug'          => $this->slug,
            'number'        => $this->number,
            'collection'    => $this->collection?->only('id', 'type', 'slug', 'name'),
            'hadith_start'  => $this->hadith_start,
            'hadith_end'    => $this->hadith_end,
            'chapter_count' => $this->chapter_count,
            'hadith_count'  => $this->hadithTotal(),
            // 'priority'      => $this->priority,
            // 'is_active'     => $this->is_active,
            'translations'  => HadithBookTranslationResource::collection($this->whenLoaded('translations')),
        ];
    }
}
