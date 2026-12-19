<?php
namespace App\Http\Requests\HadithChapter;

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
        $chapter = $this->route('hadith_chapter');

        return [
            'name'           => ['required', 'string', 'max:255'],
            'chapter_number' => [
                'sometimes',
                'required',
                'integer',
                'min:0',
                Rule::unique('hadith_chapters', 'chapter_number')
                    ->where(fn($q) => $q->where('hadith_book_id', $chapter?->hadith_book_id))
                    ->ignore($chapter?->id),
            ],
            'slug'           => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('hadith_chapters', 'slug')
                    ->where(fn($q) => $q->where('hadith_book_id', $chapter?->hadith_book_id))
                    ->ignore($chapter?->id),
            ],
            'hadith_count'   => ['nullable', 'integer', 'min:0'],
            'sort'           => ['sometimes', 'required', 'integer', 'min:0'],
        ];
    }
}
