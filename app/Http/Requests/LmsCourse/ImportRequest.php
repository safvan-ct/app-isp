<?php
namespace App\Http\Requests\LmsCourse;

use App\Services\Lms\LmsLessonFiles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(LmsLessonFiles $files): array
    {
        return [
            'course'  => ['required', 'string', Rule::in($files->courses())],
            'replace' => ['sometimes', 'boolean'],
        ];
    }
}
