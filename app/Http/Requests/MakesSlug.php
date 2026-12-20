<?php
namespace App\Http\Requests;

use Illuminate\Support\Str;

/** For courses, chapters and lessons: titles per language, and a web address made from the English title when none is given. */
trait MakesSlug
{
    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => Str::slug((string) ($this->input('slug') ?: $this->input('titles.en')))]);
    }

    private function titleRules(): array
    {
        return [
            'titles'   => ['nullable', 'array:' . implode(',', array_keys(config('app.languages')))],
            'titles.*' => ['nullable', 'string', 'max:191'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.required' => 'Please fill in the English title or the web address.',
            'slug.unique'   => 'This web address is already used here. Please choose another one.',
        ];
    }
}
