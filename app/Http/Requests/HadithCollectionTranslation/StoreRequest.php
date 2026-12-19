<?php
namespace App\Http\Requests\HadithCollectionTranslation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'hadith_collection_id' => ['required', 'exists:hadith_collections,id'],
            'lang'                 => [
                'required',
                Rule::in(array_keys(config('app.languages'))),
                Rule::unique('hadith_collection_translations', 'lang')
                    ->where(fn($q) => $q->where('hadith_collection_id', $this->input('hadith_collection_id')))
                    ->ignore($this->route('hadith_collection_translation')?->id),
            ],
            'name'                 => ['required', 'string', 'max:191'],
            'name_romanized'       => ['nullable', 'string', 'max:191'],
            'writer'               => ['nullable', 'string', 'max:191'],
            'description'          => ['nullable', 'string'],
        ];
    }
}
