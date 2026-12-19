<?php
namespace App\Http\Requests\HadithVerseTranslation;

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
            'hadith_verse_id'  => ['required', 'exists:hadith_verses,id'],
            'lang'             => [
                'required',
                Rule::in(array_keys(config('app.languages'))),
                Rule::unique('hadith_verse_translations', 'lang')
                    ->where(fn($q) => $q->where('hadith_verse_id', $this->input('hadith_verse_id')))
                    ->ignore($this->route('hadith_verse_translation')?->id),
            ],
            'narrator'         => ['nullable', 'string', 'max:500'],
            'heading'          => ['nullable', 'string'],
            'text'             => ['required', 'string'],
            'status_romanized' => ['nullable', 'string', 'max:100'],
        ];
    }
}
