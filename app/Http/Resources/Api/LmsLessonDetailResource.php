<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LmsLessonDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $requestedLang = $request->query('translation');

        $requestedTranslation = $this->translations->firstWhere('lang', $requestedLang)
            ?? $this->translations->first();

        $chapter = $this->whenLoaded('chapter');
        $chapterTranslation = $chapter?->translations?->firstWhere('lang', $requestedLang)
            ?? $chapter?->translations?->first();

        $course = $chapter?->course;
        $courseTranslation = $course?->translations?->firstWhere('lang', $requestedLang)
            ?? $course?->translations?->first();

        $content = $this->contents->firstWhere('lang', $requestedLang)
            ?? $this->contents->first();

        return [
            'id'          => $this->id,
            'slug'        => $this->slug,
            'course'      => $course ? [
                'id'    => $course->id,
                'slug'  => $course->slug,
                'title' => $courseTranslation?->title,
            ] : null,
            'module'      => $chapter ? [
                'id'    => $chapter->id,
                'slug'  => $chapter->slug,
                'title' => $chapterTranslation?->title,
            ] : null,
            'translation' => $requestedTranslation ? [
                'id'    => $requestedTranslation->id,
                'lang'  => $requestedTranslation->lang,
                'title' => $requestedTranslation->title,
                'desc'  => $requestedTranslation->desc,
            ] : null,
            'content'     => $content ? new LmsLessonContentResource($content) : null,
            'references'  => LmsLessonReferenceResource::collection($this->whenLoaded('references')),
            'questions'   => LmsLessonQuestionResource::collection($this->whenLoaded('questions')),
        ];
    }
}
