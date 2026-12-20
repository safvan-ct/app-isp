<?php
namespace App\Http\Requests\LmsLessonQuestion;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** A language without any text is left out, so one language can be added later. */
    protected function prepareForValidation(): void
    {
        $isFilled = fn($text) => is_array($text)
            && array_filter([$text['question'] ?? null, $text['explanation'] ?? null, ...(array) ($text['options'] ?? [])]);

        $this->merge(['translations' => array_filter((array) $this->input('translations'), $isFilled)]);
    }

    /** translations: {"en": {"question": "...", "options": ["...", "..."], "explanation": "..."}} */
    public function rules(): array
    {
        return [
            'correct_option'             => ['required', 'integer', 'min:0', 'max:3'],
            'translations'               => ['required', 'array:' . implode(',', config('app.lesson_languages'))],
            'translations.*.question'    => ['required', 'string', 'max:1000'],
            'translations.*.options'     => ['required', 'array', 'min:2', 'max:4'],
            'translations.*.options.*'   => ['required', 'string', 'max:500'],
            'translations.*.explanation' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $options = collect($this->input('translations'))->pluck('options');

            if ($options->map(fn($list) => count($list))->unique()->count() > 1) {
                $validator->errors()->add('translations', 'Every language needs the same number of answers.');
            } elseif ($this->integer('correct_option') >= count($options->first())) {
                $validator->errors()->add('correct_option', 'Choose the right answer.');
            } elseif ($options->contains(fn($list) => count(array_unique($list)) < count($list))) {
                $validator->errors()->add('translations', 'Two answers are the same.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'translations.required'             => 'Please write the question.',
            'correct_option.required'           => 'Choose the right answer.',
            'translations.*.question.required'  => 'Please write the question in every language that you started.',
            'translations.*.options.*.required' => 'An answer is empty.',
        ];
    }
}
