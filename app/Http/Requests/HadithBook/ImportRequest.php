<?php
namespace App\Http\Requests\HadithBook;

use App\Enums\HadithCollectionType;
use App\Models\HadithCollection;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type'          => ['bail', 'required', Rule::enum(HadithCollectionType::class), $this->hasCollections(...)],
            // Empty = every collection of the type.
            'collection_id' => [
                'nullable', 'integer',
                Rule::exists('hadith_collections', 'id')->where(fn($q) => $q->where('type', $this->string('type'))),
            ],
            // "Check again" in Import Logs: no log when the source still has nothing.
            'check'         => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['collection_id.exists' => 'This collection does not belong to the chosen source.'];
    }

    private function hasCollections(string $attribute, mixed $value, Closure $fail): void
    {
        if (HadithCollection::where('type', $value)->doesntExist()) {
            $fail('There are no ' . HadithCollectionType::from($value)->label() . ' collections yet. Run Import Collections first.');
        }
    }
}
