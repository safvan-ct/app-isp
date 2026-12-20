<?php
namespace App\Http\Requests\Course;

use App\Services\Lesson\LessonFiles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(LessonFiles $files): array
    {
        return ['course' => ['required', 'string', Rule::in($files->courses())]];
    }
}
