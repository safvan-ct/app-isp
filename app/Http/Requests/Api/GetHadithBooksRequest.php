<?php
namespace App\Http\Requests\Api;

use App\Enums\HadithCollectionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GetHadithBooksRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'book_name'   => ['nullable', 'string', 'max:255'],
            'type'        => ['nullable', Rule::enum(HadithCollectionType::class)],
            'collection'  => ['nullable', 'string', 'max:191'],
            'translation' => ['nullable', 'string', 'max:10'],
            'active'      => ['nullable', 'boolean'],
            'per_page'    => ['nullable', 'integer', 'min:1', 'max:100'],
            'cursor'      => ['nullable', 'string'],
        ];
    }
}
