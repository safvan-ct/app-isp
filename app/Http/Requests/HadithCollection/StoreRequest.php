<?php
namespace App\Http\Requests\HadithCollection;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $collection = $this->route('hadith_collection');

        $rules = [
            'name'     => ['required', 'string', 'max:191', Rule::unique('hadith_collections', 'name')->ignore($collection?->id)],
            'priority' => ['sometimes', 'required', 'integer', 'min:0'],
        ];

        // The slug is fixed after creation: API links and the import depend on it.
        if (! $collection) {
            $rules['slug'] = ['required', 'string', 'max:191', Rule::unique('hadith_collections', 'slug')];
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->slug)) {
            $this->merge(['slug' => Str::slug($this->slug)]);
        }
    }
}
