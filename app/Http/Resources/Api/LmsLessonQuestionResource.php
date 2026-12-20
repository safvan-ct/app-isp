<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** A question of a lesson, loaded with the requested language only. */
class LmsLessonQuestionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $translation = $this->translations->first();

        return [
            'id'             => $this->id,
            'question'       => $translation?->question,
            'options'        => $translation?->options ?? [],
            'correct_option' => $this->correct_option, // Position in options, from 0
            'explanation'    => $translation?->explanation,
        ];
    }
}
