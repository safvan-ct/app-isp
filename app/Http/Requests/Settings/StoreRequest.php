<?php
namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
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
            'key'   => ['required', 'string', 'max:191', Rule::unique('settings', 'key')->ignore($this->route('setting')?->id)],
            'value' => ['required'],
        ];
    }

    /** Setting keys are always stored in lowercase. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->key)) {
            $this->merge(['key' => Str::lower($this->key)]);
        }
    }
}
