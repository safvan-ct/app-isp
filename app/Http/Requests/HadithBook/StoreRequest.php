<?php
namespace App\Http\Requests\HadithBook;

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
            'hadith_collection_id' => ['nullable', 'exists:hadith_collections,id'],
            'name'                 => ['required', 'string', 'max:255'],
            'writer'               => ['nullable', 'string', 'max:255'],
            'abbreviation'         => ['nullable', 'string', 'max:50'],
            'status'               => ['nullable', 'string', 'max:100'], // hadith grading, not the active flag
            'group'                => ['nullable', 'string', 'max:100'],
            'life_span'            => ['nullable', 'string', 'max:100'],
            'priority'             => ['sometimes', 'required', 'integer', 'min:0'],
        ];
    }
}
