<?php
namespace App\Services\Lms;

use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Reads database/courses. The format is described in database/courses/README.md.
 *
 * {course}/course.json       titles, level and the outline
 * {course}/{chapter}.json    the lessons of one chapter, by slug
 */
class LmsLessonFiles
{
    /** @return string[] Slugs of the courses that have files, in their order */
    public function courses(): array
    {
        return collect(File::glob($this->path('*/course.json')))
            ->map(fn(string $file) => basename(dirname($file)))
            ->sortBy(fn(string $slug) => $this->course($slug)['sort'])
            ->values()
            ->all();
    }

    public function course(string $slug): array
    {
        return $this->read("{$slug}/course.json");
    }

    /** The written lessons of a chapter, by slug. Empty when nothing is written yet. */
    public function lessons(string $course, string $chapter): array
    {
        $file = "{$course}/{$chapter}.json";

        return File::exists($this->path($file)) ? $this->read($file)['lessons'] : [];
    }

    /** @return array<int, array{slug:string, title:string, written:int, total:int}> What can be imported */
    public function summary(): array
    {
        return array_map(function (string $slug) {
            $course   = $this->course($slug);
            $chapters = collect($course['chapters']);

            return [
                'slug'    => $slug,
                'title'   => $course['title']['en'],
                'written' => $chapters->sum(fn($chapter) => count($this->lessons($slug, $chapter['slug']))),
                'total'   => $chapters->sum(fn($chapter) => count($chapter['lessons'])),
            ];
        }, $this->courses());
    }

    /**
     * The languages of a written lesson. English always belongs to it. Another one belongs to it as soon as
     * any of its texts is there, and then it has to be complete.
     *
     * @return string[]
     */
    public static function languages(array $lesson): array
    {
        $hasText = fn(string $lang) => ! empty($lesson[$lang])
            || collect($lesson['references'] ?? [])->contains(fn($reference) => ! empty($reference['title'][$lang]) || ! empty($reference['text'][$lang]))
            || collect($lesson['questions'] ?? [])->contains(fn($question) => ! empty($question[$lang]));

        return array_values(array_filter(config('app.lesson_languages'), fn($lang) => $lang === 'en' || $hasText($lang)));
    }

    /** Long texts may be a list of lines. */
    public static function text(string | array | null $text): string
    {
        return is_array($text) ? implode("\n", $text) : (string) $text;
    }

    private function read(string $file): array
    {
        $data = json_decode(File::get($this->path($file)), true);

        if (! is_array($data)) {
            throw new RuntimeException("The file {$file} is not valid JSON: " . json_last_error_msg());
        }

        return $data;
    }

    private function path(string $file): string
    {
        return config('app.lesson_files') . "/{$file}";
    }
}
