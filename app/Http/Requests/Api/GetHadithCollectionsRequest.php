<?php
namespace App\Http\Requests\Api;

use App\Enums\HadithCollectionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GetHadithCollectionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type'        => ['nullable', Rule::enum(HadithCollectionType::class)],
            'translation' => ['nullable', 'string', 'max:10'],
            'per_page'    => ['nullable', 'integer', 'min:1', 'max:100'],
            'cursor'      => ['nullable', 'string'],
        ];
    }
}
