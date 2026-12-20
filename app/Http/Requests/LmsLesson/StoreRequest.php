<?php
namespace App\Http\Requests\LmsLesson;

use App\Http\Requests\MakesSlug;
use App\Models\LmsChapter;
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
        $courseId = LmsChapter::whereKey($lesson?->chapter_id ?? $this->input('chapter_id'))->value('course_id');

        return $this->titleRules() + [
            'chapter_id' => $lesson ? ['exclude'] : ['required', 'exists:lms_chapters,id'],
            'slug'       => [
                'required',
                'string',
                'max:191',
                Rule::unique('lms_lessons', 'slug')
                    ->where(fn($q) => $q->whereIn('chapter_id', LmsChapter::where('course_id', $courseId)->pluck('id')))
                    ->ignore($lesson?->id),
            ],
        ];
    }
}
