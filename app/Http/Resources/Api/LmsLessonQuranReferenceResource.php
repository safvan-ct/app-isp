<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LmsLessonQuranReferenceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'surah_id'     => $this->surah_id,
            'surah_number' => $this->surah_id,
            'surah_slug'   => $this->surah?->slug,
            'verse_no'     => $this->verse_no,
            'verse_to'     => $this->verse_to,
        ];
    }
}
