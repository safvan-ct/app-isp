<?php
namespace App\Http\Requests\Chapter;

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

    /** A chapter stays in its course. */
    public function rules(): array
    {
        $chapter  = $this->route('chapter');
        $courseId = $chapter?->course_id ?? $this->input('course_id');

        return $this->titleRules() + [
            'course_id' => $chapter ? ['exclude'] : ['required', 'exists:courses,id'],
            'slug'      => [
                'required',
                'string',
                'max:191',
                Rule::unique('chapters', 'slug')
                    ->where(fn($q) => $q->where('course_id', $courseId))
                    ->ignore($chapter?->id),
            ],
        ];
    }
}
