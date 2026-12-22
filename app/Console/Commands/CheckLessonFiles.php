<?php
namespace App\Console\Commands;

use App\Services\Lms\LmsLessonFileChecker;
use App\Services\Lms\LmsLessonFiles;
use Illuminate\Console\Command;

/** Only reads the files and the database. */
class CheckLessonFiles extends Command
{
    protected $signature = 'lessons:check {course? : Folder in database/courses, or all} {--chapter=}';

    protected $description = 'Check the lesson files: verses, hadiths, gradings, languages and quiz';

    public function handle(LmsLessonFiles $files, LmsLessonFileChecker $checker): int
    {
        $found = 0;

        foreach ($this->argument('course') ? [$this->argument('course')] : $files->courses() as $slug) {
            $course  = $files->course($slug);
            $written = 0;
            $missing = array_fill_keys(config('app.lesson_languages'), 0);
            $report  = function (string $place, array $problems) use (&$found) {
                foreach ($problems as $problem) {
                    $this->error("{$place}: {$problem}");
                    $found++;
                }
            };

            $report($slug, $checker->courseProblems($course));

            foreach ($course['chapters'] as $chapter) {
                if ($this->option('chapter') && $this->option('chapter') !== $chapter['slug']) {
                    continue;
                }

                $outline = array_column($chapter['lessons'], null, 'slug');

                foreach ($files->lessons($slug, $chapter['slug']) as $lessonSlug => $lesson) {
                    $written++;
                    foreach (array_diff(array_keys($missing), LmsLessonFiles::languages($lesson)) as $lang) {
                        $missing[$lang]++;
                    }
                    $report("{$slug}/{$chapter['slug']}/{$lessonSlug}", isset($outline[$lessonSlug])
                        ? $checker->lessonProblems($lesson, $outline[$lessonSlug])
                        : ['This lesson is not in course.json.']);
                }
            }

            $this->line("{$slug}: {$written} written lessons checked.");
            foreach (array_filter($missing) as $lang => $count) {
                $this->line("  {$count} of them not written in " . config("app.languages.{$lang}") . '.');
            }
        }

        $found ? $this->error("{$found} problem(s).") : $this->info('No problems.');

        return $found ? self::FAILURE : self::SUCCESS;
    }
}
