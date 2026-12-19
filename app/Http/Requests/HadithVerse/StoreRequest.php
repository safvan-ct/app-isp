<?php
namespace App\Http\Requests\HadithVerse;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'heading'        => ['nullable', 'string'],
            'text'           => ['required', 'string'],
            'volume'         => ['nullable', 'integer', 'min:0'],
            'status'         => ['nullable', 'string', 'max:1000'], // hadith grading, not the active flag
            'graded_by'      => ['nullable', 'string', 'max:191'],
            // Text, and not unique: sources write "8 a" and repeat numbers.
            'hadith_number'  => ['nullable', 'string', 'max:100'],
            'chapter_number' => ['nullable', 'string', 'max:30'],
        ];
    }
}
