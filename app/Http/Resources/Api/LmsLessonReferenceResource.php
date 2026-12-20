<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LmsLessonReferenceResource extends JsonResource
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
            'quran_references'  => LmsLessonQuranReferenceResource::collection($this->whenLoaded('quranReferences')),
            'hadith_references' => LmsLessonHadithReferenceResource::collection($this->whenLoaded('hadithReferences')),
        ];
    }
}
