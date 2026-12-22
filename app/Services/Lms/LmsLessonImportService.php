<?php
namespace App\Services\Lms;

use App\Enums\ImportSource;
use App\Enums\ImportType;
use App\Models\LmsChapter;
use App\Models\LmsCourse;
use App\Models\ImportLog;
use App\Models\LmsInstructor;
use App\Models\LmsLesson;
use App\Models\LmsLessonContent;
use App\Models\LmsLessonReference;
use App\Services\ImportLogService;
use App\Support\CleanHtml;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Brings the lesson files of one course into the database, as texts that visitors do not see until staff publish them.
 *
 * Importing again only changes texts that nobody edited or published. Titles, order and switches belong to staff.
 * With "replace", a published or reviewed lesson that nobody on staff edited is replaced too when its file changed,
 * and goes back to review.
 */
class LmsLessonImportService
{
    public function __construct(
        protected LmsLessonFiles $files,
        protected LmsLessonFileChecker $checker,
        protected LmsLessonSources $sources,
        protected ImportLogService $importLogService,
    ) {}

    /** @return array{status:bool, message:string, warnings:string[], new_count:int, updated_count:int, skipped_count:int, log_id:int} */
    public function import(string $slug, bool $replace = false): array
    {
        set_time_limit(0);

        $course = $this->files->course($slug);

        return $this->importLogService->run(
            ImportType::LESSONS,
            ImportSource::FILES,
            $course['title']['en'],
            fn(ImportLog $log) => $this->importCourse($slug, $course, $log, $replace),
            ['total_parts' => count($course['chapters'])]
        );
    }

    private function importCourse(string $slug, array $file, ImportLog $log, bool $replace = false): array
    {
        if ($problems = $this->checker->courseProblems($file)) {
            return ['status' => false, 'message' => 'The outline of this course has errors.', 'warnings' => $problems];
        }

        $course   = $this->saveCourse($slug, $file);
        $total    = ['new' => 0, 'updated' => 0, 'skipped' => 0];
        $results  = [];
        $warnings = [];
        $failed   = 0;

        foreach ($file['chapters'] as $index => $chapterFile) {
            $counts = ['new' => 0, 'updated' => 0, 'skipped' => 0];

            try {
                $chapter  = $this->saveChapter($course, $chapterFile, $index + 1);
                $written  = $this->files->lessons($slug, $chapterFile['slug']);
                $problems = [];

                foreach ($chapterFile['lessons'] as $position => $outline) {
                    $lesson = $this->saveOutline($chapter, $outline, $position + 1);
                    $text   = $written[$outline['slug']] ?? null;

                    if (! $text) {
                        continue;
                    }

                    if ($found = $this->checker->lessonProblems($text, $outline)) {
                        array_push($problems, ...array_map(fn($problem) => "Lesson \"{$outline['title']['en']}\": {$problem}", $found));
                        continue;
                    }

                    $counts[DB::transaction(fn() => $this->saveLesson($lesson, $text, $replace))]++;

                    foreach ($text['check'] ?? [] as $note) {
                        $warnings[] = "Lesson \"{$outline['title']['en']}\": Please check: {$note}";
                    }
                }

                array_push($warnings, ...$problems);
                $results[] = ['name' => $chapterFile['title']['en'], 'new' => $counts['new'], 'updated' => $counts['updated']];
                $problems
                    ? $this->importLogService->partFailed($log, $chapterFile['title']['en'])
                    : $this->importLogService->partDone($log, $chapterFile['title']['en']);
                $failed += $problems ? 1 : 0;
            } catch (Throwable $e) {
                $failed++;
                $warnings[] = "Chapter \"{$chapterFile['title']['en']}\": " . $this->importLogService->explain($e);
                $this->importLogService->partFailed($log, $chapterFile['title']['en']);
            }

            foreach ($counts as $name => $count) {
                $total[$name] += $count;
            }
        }

        return [
            'status'        => $failed === 0,
            'message'       => ($failed ? "{$failed} chapter(s) have lessons that could not be imported." : 'Lessons import completed.')
                . " New: {$total['new']}, Updated: {$total['updated']}, Left as they are: {$total['skipped']}",
            'warnings'      => $warnings,
            'results'       => $results,
            'new_count'     => $total['new'],
            'updated_count' => $total['updated'],
            'skipped_count' => $total['skipped'],
        ];
    }

    // ==========================================
    // Outline: only what is missing is added
    // ==========================================
    private function saveCourse(string $slug, array $file): LmsCourse
    {
        $course = LmsCourse::firstOrCreate(['slug' => $slug], [
            'type'        => $file['type'],
            'sort'        => $file['sort'],
            'coming_soon' => $file['coming_soon'] ?? false,
            'status'      => false,
        ]);

        foreach ($file['title'] as $lang => $title) {
            $course->allTranslations()->firstOrCreate(['lang' => $lang], [
                'title'     => $title,
                'desc'      => $file['desc'][$lang] ?? null,
                'duration'  => $file['duration'] ?? null,
                'author_id' => isset($file['author']) ? LmsInstructor::firstOrCreate(['name' => $file['author']])->id : null,
                'status'    => true,
            ]);
        }

        return $course;
    }

    private function saveChapter(LmsCourse $course, array $file, int $sort): LmsChapter
    {
        $chapter = LmsChapter::firstOrCreate(['course_id' => $course->id, 'slug' => $file['slug']], ['sort' => $sort, 'status' => true]);

        foreach ($file['title'] as $lang => $title) {
            $chapter->allTranslations()->firstOrCreate(['lang' => $lang], ['title' => $title, 'status' => true]);
        }

        return $chapter;
    }

    private function saveOutline(LmsChapter $chapter, array $file, int $sort): LmsLesson
    {
        // Staff can have moved the lesson to another chapter.
        $lesson = LmsLesson::where('slug', $file['slug'])->whereRelation('chapter', 'course_id', $chapter->course_id)->first()
            ?? LmsLesson::create(['chapter_id' => $chapter->id, 'slug' => $file['slug'], 'sort' => $sort, 'status' => true]);

        foreach ($file['title'] as $lang => $title) {
            $lesson->allTranslations()->firstOrCreate(['lang' => $lang], ['title' => $title, 'status' => false]);
        }

        return $lesson;
    }

    // ==========================================
    // Lesson
    // ==========================================
    /** @return string new, updated or skipped */
    private function saveLesson(LmsLesson $lesson, array $file, bool $replace = false): string
    {
        $contents = $lesson->allContents()->get()->keyBy('lang');

        if ($replace && $this->isReplaceable($contents, $file)) {
            $this->backToReview($lesson);
            $contents = $lesson->allContents()->get()->keyBy('lang');
        }

        $isDraft   = fn(LmsLessonContent $content) => $content->origin === LmsLessonContent::ORIGIN_CLAUDE && ! $content->reviewed_at && ! $content->status;
        $hasShared = $lesson->allReferences()->exists() || $lesson->allQuestions()->exists();
        $changed   = false;

        foreach (LmsLessonFiles::languages($file) as $lang) {
            $content = $contents->get($lang);

            if ($content && ! $isDraft($content)) {
                continue;
            }

            $lesson->allContents()->updateOrCreate(['lang' => $lang], [
                'notes'     => CleanHtml::clean(LmsLessonFiles::text($file[$lang]['notes'])),
                'key_notes' => array_map(fn(string $point) => ['title' => $point, 'desc' => ''], $file[$lang]['key_notes']),
                'origin'    => LmsLessonContent::ORIGIN_CLAUDE,
                'status'    => false,
            ]);
            $lesson->allTranslations()->where('lang', $lang)->update(['desc' => $file[$lang]['desc'] ?? null]);
            $changed = true;
        }

        // References and quiz have no switch of their own: added to a lesson that is online, visitors would see them at once.
        if ($contents->every($isDraft) && ($contents->isNotEmpty() || ! $hasShared)) {
            $this->saveReferences($lesson, $file['references']);
            $this->saveQuestions($lesson, $file['questions'], LmsLessonFiles::languages($file));
            $changed = true;
        } else {
            $offline = array_filter(LmsLessonFiles::languages($file), fn($lang) => ! $contents->get($lang)?->status);
            $changed = $this->addLanguages($lesson, $file, $offline) || $changed;
        }

        return match (true) {
            ! $changed             => 'skipped',
            $contents->isEmpty()   => 'new',
            default                => 'updated',
        };
    }

    /**
     * A lesson that only this import ever wrote, in languages that the file still has, and whose file text changed.
     *
     * @param  \Illuminate\Support\Collection<string, LmsLessonContent>  $contents
     */
    private function isReplaceable($contents, array $file): bool
    {
        $languages = LmsLessonFiles::languages($file);

        if ($contents->isEmpty()
            || $contents->contains(fn(LmsLessonContent $content) => $content->origin !== LmsLessonContent::ORIGIN_CLAUDE)
            || $contents->keys()->diff($languages)->isNotEmpty()) {
            return false;
        }

        return collect($languages)->contains(fn(string $lang) => ! $contents->has($lang)
            || $contents[$lang]->notes !== CleanHtml::clean(LmsLessonFiles::text($file[$lang]['notes']))
            || array_column($contents[$lang]->key_notes ?? [], 'title') !== $file[$lang]['key_notes']);
    }

    /** Offline and not reviewed: the texts are drafts again, and the import replaces them with references and quiz */
    private function backToReview(LmsLesson $lesson): void
    {
        $lesson->allTranslations()->update(['status' => false]);
        $lesson->allContents()->update(['status' => false, 'reviewed_by' => null, 'reviewed_at' => null]);
    }

    /**
     * References and quiz of a lesson that staff edited or published get only the languages they do not have yet.
     * An item counts as the same one when its English text is still that of the file.
     *
     * @param  string[]  $languages  Only languages that are not online
     */
    private function addLanguages(LmsLesson $lesson, array $file, array $languages): bool
    {
        $added      = false;
        $references = collect($file['references'])->keyBy(fn($item) => $item['title']['en'] . "\n" . $item['text']['en']);
        $questions  = collect($file['questions'])->keyBy(fn($item) => json_encode([$item['correct'], $item['en']['question'], $item['en']['options']]));

        foreach ($lesson->allReferences()->get() as $reference) {
            $texts   = collect($reference->translations)->keyBy('lang');
            $source  = $references->get(($texts['en']['title'] ?? '') . "\n" . ($texts['en']['text'] ?? ''));
            $missing = $source ? array_filter($languages, fn($lang) => ! $texts->has($lang)) : [];

            if ($missing) {
                $new = array_map(fn($lang) => ['lang' => $lang, 'title' => $source['title'][$lang], 'text' => $source['text'][$lang]], $missing);
                $reference->update(['translations' => [...$texts->values(), ...array_values($new)]]);
                $added = true;
            }
        }

        foreach ($lesson->allQuestions()->with('translations')->get() as $question) {
            $texts  = $question->translations->keyBy('lang');
            $source = $questions->get(json_encode([$question->correct_option, $texts->get('en')?->question, $texts->get('en')?->options]));

            foreach ($source ? $languages : [] as $lang) {
                if (! $texts->has($lang)) {
                    $question->translations()->create(['lang' => $lang] + $source[$lang]);
                    $added = true;
                }
            }
        }

        return $added;
    }

    private function saveReferences(LmsLesson $lesson, array $references): void
    {
        $lesson->allReferences()->get()->each->delete();

        foreach ($references as $index => $file) {
            $reference = LmsLessonReference::create([
                'lesson_id'    => $lesson->id,
                'title'        => $file['title']['en'],
                'translations' => collect($file['title'])
                    ->map(fn($title, $lang) => ['lang' => $lang, 'title' => $title, 'text' => $file['text'][$lang] ?? ''])
                    ->values()
                    ->all(),
                'sort'         => $index + 1,
                'status'       => true,
            ]);

            foreach ($file['quran'] ?? [] as $source) {
                [$chapter, $from, $to] = $this->sources->range($source['at']);
                $reference->allQuranReferences()->create(['surah_id' => $chapter, 'verse_no' => $from, 'verse_to' => $to, 'status' => true]);
            }

            foreach ($file['hadith'] ?? [] as $source) {
                $hadith = $this->sources->hadith($source['at']);
                $reference->allHadithReferences()->create(['hadith_verse_id' => $hadith->id, 'verse_no' => (int) $hadith->hadith_number, 'status' => true]);
            }
        }
    }

    private function saveQuestions(LmsLesson $lesson, array $questions, array $languages): void
    {
        $lesson->allQuestions()->get()->each->delete();

        foreach ($questions as $index => $file) {
            $question = $lesson->allQuestions()->create(['correct_option' => $file['correct'], 'sort' => $index + 1, 'status' => true]);

            foreach ($languages as $lang) {
                $question->translations()->create(['lang' => $lang] + $file[$lang]);
            }
        }
    }
}
