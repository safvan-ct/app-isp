<?php
namespace App\Http\Requests\Contact;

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
            'name'    => ['required'],
            'email'   => ['required', 'email'],
            'message' => ['required', 'min:5'],
        ];
    }
}
