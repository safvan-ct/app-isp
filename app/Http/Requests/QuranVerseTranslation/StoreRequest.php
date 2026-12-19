<?php
namespace App\Http\Requests\QuranVerseTranslation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $texts = [
            'text'           => ['required', 'string'],
            'text_romanized' => ['nullable', 'string'],
        ];

        // The verse and the language of an existing translation are fixed.
        if ($this->route('quran_verse_translation')) {
            return $texts;
        }

        return $texts + [
            'quran_verse_id' => ['required', 'integer', Rule::exists('quran_verses', 'id')],
            'lang'           => [
                'required',
                // Arabic is the text of the verse itself.
                Rule::in(array_keys(Arr::except(config('app.languages'), 'ar'))),
                Rule::unique('quran_verse_translations', 'lang')
                    ->where(fn($q) => $q->where('quran_verse_id', $this->input('quran_verse_id'))),
            ],
        ];
    }
}
