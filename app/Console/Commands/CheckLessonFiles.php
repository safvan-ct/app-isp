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
            $report  = fn(string $place, array $problems) => array_walk($problems, function ($problem) use ($place, &$found) {
                $this->error("{$place}: {$problem}");
                $found++;
            });

            $report($slug, $checker->courseProblems($course));

            foreach ($course['chapters'] as $chapter) {
                if ($this->option('chapter') && $this->option('chapter') !== $chapter['slug']) {
                    continue;
                }

                $outline = array_column($chapter['lessons'], null, 'slug');

                foreach ($files->lessons($slug, $chapter['slug']) as $lessonSlug => $lesson) {
                    $written++;
                    $report("{$slug}/{$chapter['slug']}/{$lessonSlug}", isset($outline[$lessonSlug])
                        ? $checker->lessonProblems($lesson, $outline[$lessonSlug])
                        : ['This lesson is not in course.json.']);
                }
            }

            $this->line("{$slug}: {$written} written lessons checked.");
        }

        $found ? $this->error("{$found} problem(s).") : $this->info('No problems.');

        return $found ? self::FAILURE : self::SUCCESS;
    }
}
