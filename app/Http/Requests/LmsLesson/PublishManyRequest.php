<?php
namespace App\Http\Requests\LmsLesson;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The lessons that the filters of the lesson list show, and the languages to publish. */
class PublishManyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lesson_ids'   => ['required', 'array'],
            'lesson_ids.*' => ['integer', 'distinct', 'exists:lms_lessons,id'],
            'languages'    => ['required', 'array'],
            'languages.*'  => ['string', 'distinct', Rule::in(config('app.lesson_languages'))],
        ];
    }

    public function messages(): array
    {
        return ['languages.required' => 'Please choose at least one language.'];
    }
}
