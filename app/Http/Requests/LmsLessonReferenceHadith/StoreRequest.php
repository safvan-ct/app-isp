<?php
namespace App\Http\Requests\LmsLessonReferenceHadith;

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
            'hadith_verse_id' => ['required', 'integer', 'exists:hadith_verses,id'],
        ];
    }
}
