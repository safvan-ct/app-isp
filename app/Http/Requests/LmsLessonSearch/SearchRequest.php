<?php
namespace App\Http\Requests\LmsLessonSearch;

use Illuminate\Foundation\Http\FormRequest;

class SearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['text' => ['required', 'string', 'min:2', 'max:100']];
    }
}
