<?php
namespace App\Http\Requests\LmsLessonReference;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** translations: {"en": {"title": "...", "text": "..."}, "ml": {...}} */
    public function rules(): array
    {
        return [
            'translations'         => ['required', 'array:' . implode(',', config('app.lesson_languages'))],
            'translations.*.title' => ['nullable', 'string', 'max:191'],
            'translations.*.text'  => ['nullable', 'string', 'max:5000'],
            'source_url'           => ['nullable', 'url:http,https', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if (collect((array) $this->input('translations'))->pluck('title')->filter()->isEmpty()) {
                $validator->errors()->add('translations', 'Please give the reference a title.');
            }
        }];
    }
}
