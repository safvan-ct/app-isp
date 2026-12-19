<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HadithCollectionTranslationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'hadith_collection_id' => $this->hadith_collection_id,
            'lang'                 => $this->lang,
            'name'                 => $this->name,
            'name_romanized'       => $this->name_romanized,
            'writer'               => $this->writer,
            'description'          => $this->description,
        ];
    }
}
