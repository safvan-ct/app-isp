<?php
namespace App\Http\Requests\HadithBookTranslation;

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
            'hadith_book_id' => ['required', 'exists:hadith_books,id'],
            'lang'           => [
                'required',
                Rule::in(array_keys(config('app.languages'))),
                Rule::unique('hadith_book_translations', 'lang')
                    ->where(fn($q) => $q->where('hadith_book_id', $this->input('hadith_book_id')))
                    ->ignore($this->route('hadith_book_translation')?->id),
            ],
            'name'           => ['required', 'string', 'max:191'],
            'name_romanized' => ['nullable', 'string', 'max:191'],
            'description'    => ['nullable', 'string'],
        ];
    }
}
