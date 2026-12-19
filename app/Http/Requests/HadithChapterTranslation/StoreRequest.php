<?php
namespace App\Http\Requests\HadithChapterTranslation;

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
            'hadith_chapter_id' => ['required', 'exists:hadith_chapters,id'],
            'lang'              => [
                'required',
                Rule::in(array_diff(array_keys(config('app.languages')), ['ar'])),
                Rule::unique('hadith_chapter_translations', 'lang')
                    ->where(fn($q) => $q->where('hadith_chapter_id', $this->input('hadith_chapter_id')))
                    ->ignore($this->route('hadith_chapter_translation')?->id),
            ],
            'name'              => ['required', 'string', 'max:1000'],
            'name_romanized'    => ['nullable', 'string', 'max:1000'],
            'description'       => ['nullable', 'string'],
        ];
    }
}
