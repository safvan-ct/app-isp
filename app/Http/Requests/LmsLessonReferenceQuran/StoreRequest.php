<?php
namespace App\Http\Requests\LmsLessonReferenceQuran;

use App\Models\QuranChapter;
use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $last = (int) QuranChapter::whereKey($this->integer('surah_id'))->value('no_of_verses');

        return [
            'surah_id' => ['required', 'integer', 'exists:quran_chapters,id'],
            'verse_no' => ['required', 'integer', 'min:1', "max:{$last}"],
            'verse_to' => ['nullable', 'integer', 'gte:verse_no', "max:{$last}"],
        ];
    }

    public function messages(): array
    {
        return [
            'verse_no.max' => 'This chapter has only :max verses.',
            'verse_to.max' => 'This chapter has only :max verses.',
            'verse_to.gte' => 'The last verse must come after the first one.',
        ];
    }
}
