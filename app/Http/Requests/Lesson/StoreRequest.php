<?php
namespace App\Http\Requests\Lesson;

use App\Http\Requests\MakesSlug;
use App\Models\Chapter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    use MakesSlug;

    public function authorize(): bool
    {
        return true;
    }

    /** A lesson stays in its chapter. The website opens it by course and slug, so the slug is unique in the whole course. */
    public function rules(): array
    {
        $lesson   = $this->route('lesson');
        $courseId = Chapter::whereKey($lesson?->chapter_id ?? $this->input('chapter_id'))->value('course_id');

        return $this->titleRules() + [
            'chapter_id' => $lesson ? ['exclude'] : ['required', 'exists:chapters,id'],
            'slug'       => [
                'required',
                'string',
                'max:191',
                Rule::unique('lessons', 'slug')
                    ->where(fn($q) => $q->whereIn('chapter_id', Chapter::where('course_id', $courseId)->pluck('id')))
                    ->ignore($lesson?->id),
            ],
        ];
    }
}
