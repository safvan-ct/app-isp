<?php
namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class GetCollectionHadithRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'translation' => ['nullable', 'string', 'max:10'],
            'book'        => ['nullable', 'string', 'max:191'],
        ];
    }
}
