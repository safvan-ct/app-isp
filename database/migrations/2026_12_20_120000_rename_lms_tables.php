<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/** The LMS tables start with "lms_", as the others start with "quran_" and "hadith_". Rows and links stay. */
return new class extends Migration
{
    private const TABLES = [
        'instructors',
        'courses',
        'course_translations',
        'chapters',
        'chapter_translations',
        'lessons',
        'lesson_translations',
        'lesson_contents',
        'lesson_references',
        'lesson_reference_quran',
        'lesson_reference_hadith',
        'lesson_questions',
        'lesson_question_translations',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            $this->rename($table, "lms_{$table}");
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            $this->rename("lms_{$table}", $table);
        }
    }

    /** Skips a table that is renamed already: MySQL cannot undo a migration that stopped halfway. */
    private function rename(string $from, string $to): void
    {
        if (Schema::hasTable($from)) {
            Schema::rename($from, $to);
        }
    }
};
