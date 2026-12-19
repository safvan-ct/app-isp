<?php
namespace App\Http\Requests\HadithCollection;

use App\Enums\HadithCollectionType;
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
            'type' => ['required', Rule::enum(HadithCollectionType::class)],
        ];
    }
}
