<?php
namespace App\Http\Requests\HadithBook;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Collection, number and slug are fixed: they decide which book the next import updates.
            'name'     => ['required', 'string', 'max:191'],
            'priority' => ['sometimes', 'required', 'integer', 'min:0'],
        ];
    }
}
