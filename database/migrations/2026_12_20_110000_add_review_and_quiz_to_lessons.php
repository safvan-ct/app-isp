<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lesson_contents', function (Blueprint $table) {
            $table->string('video_url')->nullable()->after('key_notes');
            $table->string('audio_url')->nullable()->after('video_url');
            $table->string('origin', 10)->default('staff')->after('audio_url')->comment('staff | claude: an untouched text of Claude may be replaced by an import');
            $table->foreignId('reviewed_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
        });

        Schema::table('lesson_references', function (Blueprint $table) {
            $table->unsignedSmallInteger('sort')->default(0)->after('translations');
            $table->string('source_url', 500)->nullable()->after('sort')->comment('A page or book outside our database');
        });

        Schema::table('lesson_reference_quran', function (Blueprint $table) {
            $table->unsignedSmallInteger('verse_to')->nullable()->after('verse_no')->comment('Last verse of a range, null for one verse');
        });

        Schema::create('lesson_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->unsignedTinyInteger('correct_option')->comment('Position in options, from 0');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('lesson_question_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_question_id')->constrained('lesson_questions')->cascadeOnDelete();
            $table->string('lang', 5);
            $table->text('question');
            $table->json('options')->comment('Same order in every language');
            $table->text('explanation')->nullable();
            $table->timestamps();

            $table->unique(['lesson_question_id', 'lang']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_question_translations');
        Schema::dropIfExists('lesson_questions');

        Schema::table('lesson_reference_quran', fn(Blueprint $table) => $table->dropColumn('verse_to'));
        Schema::table('lesson_references', fn(Blueprint $table) => $table->dropColumn(['sort', 'source_url']));
        Schema::table('lesson_contents', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
            $table->dropColumn(['video_url', 'audio_url', 'origin', 'reviewed_by', 'reviewed_at']);
        });
    }
};
