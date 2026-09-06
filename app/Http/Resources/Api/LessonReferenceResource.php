<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LessonReferenceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'title'             => $this->title,
            'simplified'        => $this->simplified,
            'translations'      => $this->translations,
            'quran_references'  => LessonQuranReferenceResource::collection($this->whenLoaded('quranReferences')),
            'hadith_references' => LessonHadithReferenceResource::collection($this->whenLoaded('hadithReferences')),
        ];
    }
}
