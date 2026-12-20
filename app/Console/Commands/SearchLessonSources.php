<?php
namespace App\Console\Commands;

use App\Repository\Lms\LmsLessonDetailInterface;
use App\Services\Lms\LmsLessonSources;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** Only reads the database. */
class SearchLessonSources extends Command
{
    protected $signature = 'lessons:search {text* : One or more searches, each in quotes}
        {--in=both : quran, hadith or both} {--limit=6} {--length=400 : Characters shown of each text}';

    protected $description = 'Find verses and hadiths for a lesson, with the address that a lesson file needs';

    public function handle(LmsLessonDetailInterface $lessonDetails): int
    {
        foreach ($this->argument('text') as $text) {
            $this->line("=== {$text}");

            if ($this->option('in') !== 'hadith') {
                foreach ($lessonDetails->searchQuran($text, (int) $this->option('limit')) as $verse) {
                    $this->show("{$verse->quran_chapter_id}:{$verse->number_in_chapter}", $verse->chapter->displayName(), $verse);
                }
            }
            if ($this->option('in') !== 'quran') {
                foreach ($lessonDetails->searchHadith($text, (int) $this->option('limit')) as $hadith) {
                    $this->show(LmsLessonSources::addressOf($hadith), $hadith->displayName() . ', ' . ($hadith->status ?: 'no grading'), $hadith);
                }
            }
        }

        return self::SUCCESS;
    }

    private function show(string $address, string $name, $verse): void
    {
        $text = Str::squish((string) $verse->translations->firstWhere('lang', 'en')?->text);

        $this->line("[{$address}] {$name}: " . Str::limit($text, (int) $this->option('length')));
    }
}
