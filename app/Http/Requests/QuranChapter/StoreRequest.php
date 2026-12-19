<?php
namespace App\Http\Requests\QuranChapter;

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
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('quran_chapters', 'name')->ignore($this->route('quran_chapter')?->id),
            ],
        ];
    }
}
