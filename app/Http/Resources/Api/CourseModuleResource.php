<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseModuleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $requestedLang = $request->query('translation');
        $translation   = $this->translations->firstWhere('lang', $requestedLang) ?? $this->translations->first();

        return [
            'id'      => $this->id,
            'slug'    => $this->slug,
            'title'   => $translation?->title,
            'lessons' => CourseLessonResource::collection($this->whenLoaded('lessons')),
        ];
    }
}
