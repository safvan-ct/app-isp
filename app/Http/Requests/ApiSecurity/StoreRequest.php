<?php
namespace App\Http\Requests\ApiSecurity;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ip' => ['required', 'ip', Rule::notIn([$this->ip()]), Rule::unique('api_blocked_ips', 'ip')],
        ];
    }

    public function messages(): array
    {
        return [
            'ip.not_in' => 'This is your own address. Blocking it would also stop the website for you.',
            'ip.unique' => 'This address is already blocked.',
        ];
    }
}
