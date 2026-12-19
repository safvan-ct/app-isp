<?php
namespace App\Http\Requests\HadithVerse;

use Illuminate\Foundation\Http\FormRequest;

class ImportJsonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file'  => ['required', 'string'],
            'force' => ['nullable', 'boolean'],
        ];
    }
}
