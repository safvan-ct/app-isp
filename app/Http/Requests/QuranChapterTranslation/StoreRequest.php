<?php
namespace App\Http\Requests\QuranChapterTranslation;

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
            'quran_chapter_id' => ['required', 'exists:quran_chapters,id'],
            'lang'             => [
                'required',
                Rule::in(array_diff(array_keys(config('app.languages')), ['ar'])),
                Rule::unique('quran_chapter_translations', 'lang')
                    ->where(fn($q) => $q->where('quran_chapter_id', $this->input('quran_chapter_id')))
                    ->ignore($this->route('quran_chapter_translation')?->id),
            ],
            'name'             => ['required', 'string', 'max:255'],
            'name_tr'          => ['required', 'string', 'max:255'],
        ];
    }
}
