<?php
namespace App\Http\Requests\QuranVerse;

use App\Models\QuranChapter;
use App\Services\Quran\QuranSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Empty = every chapter.
            'chapter_id'   => ['nullable', 'integer', Rule::exists('quran_chapters', 'id')],
            // Left out = every language. Sent but empty = nothing was chosen.
            'languages'    => ['sometimes', 'required', 'array'],
            'languages.*'  => ['string', Rule::in(array_keys(app(QuranSource::class)->editions()))],
        ];
    }

    public function messages(): array
    {
        return ['languages.required' => 'Choose at least one language.'];
    }

    /** @return array<callable> */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (QuranChapter::doesntExist()) {
                    $validator->errors()->add('chapter_id', 'There are no chapters yet. Import the chapters first.');
                }
            },
        ];
    }
}
