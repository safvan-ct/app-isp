<?php
namespace App\Http\Requests\Role;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:191', Rule::unique('roles', 'name')->ignore($this->route('role')?->id)],
            'permissions' => ['required', 'array', Rule::in(Permission::pluck('name')->toArray())],
        ];
    }
}
