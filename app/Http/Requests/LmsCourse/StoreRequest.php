<?php
namespace App\Http\Requests\LmsCourse;

use App\Enums\LmsCourseType;
use App\Http\Requests\MakesSlug;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    use MakesSlug;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $courseId = $this->route('course')?->id;

        return $this->titleRules() + [
            'slug'        => ['required', 'string', 'max:191', Rule::unique('lms_courses', 'slug')->ignore($courseId)],
            'type'        => ['required', Rule::enum(LmsCourseType::class)],
            'coming_soon' => ['nullable', 'boolean'],
        ];
    }
}
