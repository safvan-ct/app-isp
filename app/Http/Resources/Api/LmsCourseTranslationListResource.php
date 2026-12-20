<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LmsCourseTranslationListResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'lang'           => $this->lang,
            'title'          => $this->title,
            'desc'           => $this->desc,
            'duration'       => $this->duration,
            'chapters_count' => (int) ($this->chapters_count ?? $this->modules_count ?? 0),
            'author'         => $this->whenLoaded('author', fn() => $this->author ? new LmsInstructorResource($this->author) : null),
        ];
    }
}
