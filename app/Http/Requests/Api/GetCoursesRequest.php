<?php
namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class GetCoursesRequest extends FormRequest
{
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
        $merge = [];
        if ($this->has('all')) {
            $val = filter_var($this->input('all'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($val !== null) {
                $merge['all'] = $val;
            }
        }
        if ($this->has('active')) {
            $val = filter_var($this->input('active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($val !== null) {
                $merge['active'] = $val;
            }
        }
        if ($this->has('type')) {
            $merge['type'] = strtolower($this->input('type'));
        }

        if (! empty($merge)) {
            $this->merge($merge);
        }
    }
}
