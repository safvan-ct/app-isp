<?php
namespace App\Http\Resources\Api;

use App\Support\CleanHtml;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LmsLessonContentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'lang'      => $this->lang,
            'notes'     => CleanHtml::clean($this->notes),
            'key_notes' => $this->key_notes,
        ];
    }
}
