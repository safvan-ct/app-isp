<?php
namespace App\Http\Requests\LmsLessonLanguage;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'             => ['required', 'string', 'max:191'],
            'desc'              => ['nullable', 'string', 'max:2000'],
            'notes'             => ['nullable', 'string', 'max:200000'],
            'key_notes'         => ['nullable', 'array', 'max:30'],
            'key_notes.*.title' => ['nullable', 'string', 'max:255'],
            'key_notes.*.desc'  => ['nullable', 'string', 'max:2000'],
            'video_url'         => ['nullable', 'url:https', 'max:191'],
            'audio_url'         => ['nullable', 'url:https', 'max:191'],
        ];
    }

    public function messages(): array
    {
        return [
            'video_url.url' => 'The video link must start with https://',
            'audio_url.url' => 'The audio link must start with https://',
        ];
    }
}
