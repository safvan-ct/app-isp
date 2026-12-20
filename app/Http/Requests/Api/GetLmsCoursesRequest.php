<?php
namespace App\Http\Requests\Api;

use App\Http\Requests\Api\Concerns\NormalizesBooleans;
use Illuminate\Foundation\Http\FormRequest;

class GetLmsCoursesRequest extends FormRequest
{
    use NormalizesBooleans;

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
            'translation' => ['required', 'string', 'max:10'],
            'type'        => ['nullable', 'string', 'in:beginner,intermediate,advanced,other'],
            'search'      => ['nullable', 'string', 'max:255'],
            'per_page'    => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'        => ['nullable', 'integer', 'min:1'],
            'cursor'      => ['nullable', 'string'],
            'all'         => ['nullable', 'boolean'],
            'active'      => ['nullable', 'boolean'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->normalizeBooleans('all', 'active');

        if ($this->has('type')) {
            $this->merge(['type' => strtolower($this->input('type'))]);
        }
    }
}
