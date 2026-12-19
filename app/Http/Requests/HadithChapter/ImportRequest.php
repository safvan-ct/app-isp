<?php
namespace App\Http\Requests\HadithChapter;

use App\Enums\HadithCollectionType;
use App\Models\HadithBook;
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
            'type'          => ['bail', 'required', Rule::enum(HadithCollectionType::class), $this->hasBooks(...)],
            // Empty = every collection of the type.
            'collection_id' => [
                'nullable', 'integer',
                Rule::exists('hadith_collections', 'id')->where(fn($q) => $q->where('type', $this->string('type'))),
            ],
            // Empty = every book of the collection, or of the type.
            'book_id'       => [
                'nullable', 'integer',
                Rule::exists('hadith_books', 'id')->where(fn($q) => $q->whereIn(
                    'hadith_collection_id',
                    HadithCollection::where('type', $this->string('type'))
                        ->when($this->integer('collection_id'), fn($q, $id) => $q->where('id', $id))
                        ->pluck('id')
                )),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'collection_id.exists' => 'This collection does not belong to the chosen source.',
            'book_id.exists'       => 'This book does not belong to the chosen source and collection.',
        ];
    }

    private function hasBooks(string $attribute, mixed $value, Closure $fail): void
    {
        if (HadithBook::whereHas('collection', fn($q) => $q->where('type', $value))->doesntExist()) {
            $fail('There are no ' . HadithCollectionType::from($value)->label() . ' books yet. Run Import Books first.');
        }
    }
}
