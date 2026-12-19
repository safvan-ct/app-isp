<?php
namespace App\Http\Requests\HadithCollection;

use App\Enums\HadithCollectionType;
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
        $rules = [
            'name'     => ['required', 'string', 'max:191'],
            'writer'   => ['nullable', 'string', 'max:191'],
            'priority' => ['sometimes', 'required', 'integer', 'min:0'],
        ];

        // The slug is fixed after creation: API links and the import depend on it.
        // Collections added by hand always have type Other (see HadithCollectionRepository::store).
        if (! $this->route('hadith_collection')) {
            $rules['slug'] = [
                'required', 'string', 'max:191',
                Rule::unique('hadith_collections', 'slug')->where(fn($q) => $q->where('type', HadithCollectionType::OTHER->value)),
            ];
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
