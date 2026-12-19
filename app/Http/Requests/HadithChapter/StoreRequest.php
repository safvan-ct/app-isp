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
            'name'           => ['required', 'string', 'max:1000'],
            // Not unique: a source can use one number for several chapters of a book.
            'chapter_number' => ['sometimes', 'required', 'string', 'max:30'],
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
