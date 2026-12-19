<?php
namespace App\Http\Requests\HadithVerse;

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
        $verse = $this->route('hadith_verse');

        return [
            'heading'        => ['nullable', 'string'],
            'text'           => ['required', 'string'],
            'volume'         => ['nullable', 'integer', 'min:0'],
            'status'         => ['nullable', 'string', 'max:100'], // hadith grading, not the active flag
            'hadith_number'  => [
                'nullable',
                'integer',
                'min:0',
                Rule::unique('hadith_verses', 'hadith_number')
                    ->where(fn($q) => $q
                        ->where('hadith_book_id', $verse?->hadith_book_id)
                        ->where('hadith_chapter_id', $verse?->hadith_chapter_id))
                    ->ignore($verse?->id),
            ],
            'chapter_number' => ['nullable', 'string', 'max:30'],
        ];
    }
}
