<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LmsCourseDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $requestedLang        = $request->query('translation');
        $requestedTranslation = $this->translations->firstWhere('lang', $requestedLang) ?? $this->translations->first();
        $arabicTranslation    = $this->translations->firstWhere('lang', 'ar');

        if ($requestedTranslation) {
            $requestedTranslation->chapters_count = (int) ($this->chapters_count ?? $this->chapters?->count() ?? 0);
        }

        $typeLabel = $this->type instanceof \App\Enums\LmsCourseType
            ? $this->type->label()
            : (\App\Enums\LmsCourseType::tryFrom((string) $this->type)?->label() ?? ucfirst((string) $this->type));

        return [
            'id'           => $this->id,
            'slug'         => $this->slug,
            'type'         => $typeLabel,
            'coming_soon'  => (bool) $this->coming_soon,
            'arabic_title' => $arabicTranslation?->title,
            'translation'  => $requestedTranslation ? new LmsCourseTranslationDetailResource($requestedTranslation) : null,
            'modules'      => LmsCourseModuleResource::collection($this->whenLoaded('chapters')),
        ];
    }
}
