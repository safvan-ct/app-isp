<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Collections (a work such as Sahih al-Bukhari, imported from one source)
        Schema::create('hadith_collections', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->comment('Source: sunnah | hadith | other');
            $table->string('slug');
            $table->string('name');
            $table->string('writer')->nullable();
            $table->boolean('has_books')->default(false);
            $table->boolean('has_chapters')->default(false);
            $table->unsignedInteger('total_hadith')->default(0);
            $table->unsignedInteger('available_hadith')->default(0);
            $table->integer('priority')->default(0);

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['type', 'slug']);
            $table->index('is_active');
        });

        Schema::create('hadith_collection_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hadith_collection_id')->constrained('hadith_collections')->onDelete('CASCADE');
            $table->string('lang');

            $table->string('name');
            $table->string('name_romanized')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('RESTRICT');

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['hadith_collection_id', 'lang'], 'unique_hadith_collection_lang');
            $table->index('is_active');
            $table->index('created_by');
        });

        // 2. Books
        Schema::create('hadith_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hadith_collection_id')->nullable()->constrained('hadith_collections')->onDelete('RESTRICT');

            $table->string('name');
            $table->string('slug')->unique();
            $table->string('abbreviation')->nullable();
            $table->string('writer')->nullable();
            $table->string('status')->nullable();
            $table->string('group')->nullable();
            $table->string('life_span')->nullable();
            $table->unsignedSmallInteger('chapter_count')->nullable();
            $table->unsignedSmallInteger('hadith_count')->nullable();
            $table->integer('priority')->default(0);

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });

        Schema::create('hadith_book_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hadith_book_id')->constrained('hadith_books')->onDelete('CASCADE');
            $table->string('lang');

            $table->string('name');
            $table->string('name_romanized')->nullable();
            $table->string('writer')->nullable();
            $table->string('writer_romanized')->nullable();
            $table->string('status_romanized')->nullable();

            $table->string('life_span_romanized')->nullable();
            $table->string('chapter_count_romanized')->nullable();
            $table->string('hadith_count_romanized')->nullable();

            if (Schema::getConnection()->getDriverName() === 'sqlite') {
                $table->text('description')->nullable();
            } else {
                $table->text('description')->nullable()->fulltext();
            }

            $table->foreignId('created_by')->constrained('users')->onDelete('RESTRICT');

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['hadith_book_id', 'lang']);
            $table->index('is_active');
            $table->index('created_by');
        });

        // 3. Chapters
        Schema::create('hadith_chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hadith_book_id')->constrained('hadith_books')->onDelete('CASCADE');

            $table->unsignedSmallInteger('chapter_number');
            $table->string('slug');
            $table->string('name');
            $table->unsignedSmallInteger('hadith_count')->nullable();
            $table->integer('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['hadith_book_id', 'chapter_number']);
            $table->unique(['hadith_book_id', 'slug']);
            $table->index('is_active');
        });

        Schema::create('hadith_chapter_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hadith_chapter_id')->constrained('hadith_chapters')->onDelete('CASCADE');

            $table->string('lang');
            $table->string('name');
            $table->string('name_romanized')->nullable();
            $table->text('description')->nullable();
            $table->text('hadith_count_romanized')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('RESTRICT');

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['hadith_chapter_id', 'lang']);
            $table->index('is_active');
            $table->index('created_by');
        });

        // 4. Hadiths
        Schema::create('hadith_verses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hadith_book_id')->constrained('hadith_books')->onDelete('CASCADE');
            $table->foreignId('hadith_chapter_id')->constrained('hadith_chapters')->onDelete('CASCADE');

            $table->unsignedSmallInteger('chapter_number')->nullable();
            $table->unsignedInteger('hadith_number')->nullable();
            $table->text('heading')->nullable();
            $table->longText('text')->nullable();
            $table->unsignedSmallInteger('volume')->nullable();
            $table->string('status')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['hadith_book_id', 'hadith_chapter_id', 'hadith_number'], 'unique_book_chapter_hadith');
            $table->index('is_active');
        });

        Schema::create('hadith_verse_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hadith_verse_id')->constrained('hadith_verses')->onDelete('CASCADE');

            $table->string('lang');
            $table->text('narrator')->nullable();
            $table->text('heading')->nullable();
            $table->text('text')->nullable();
            $table->string('status_romanized')->nullable();
            $table->foreignId('created_by')->constrained('users')->default(1);

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['hadith_verse_id', 'lang']);
            $table->index('is_active');
            $table->index('created_by');
        });

        // 5. Import logs
        Schema::create('hadith_verse_import_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hadith_book_id')->constrained('hadith_books')->onDelete('CASCADE');
            $table->foreignId('hadith_chapter_id')->nullable()->constrained('hadith_chapters')->onDelete('CASCADE');

            // Page tracking
            $table->unsignedInteger('total_pages')->default(0);
            $table->json('success_pages')->nullable()->comment('Array of successfully imported page numbers');
            $table->json('failed_pages')->nullable()->comment('Array of page numbers that failed');
            $table->json('failed_hadiths')->nullable()->comment('Array of {page, hadith_id, reason}');

            // Status: pending | in_progress | completed | failed
            $table->string('status', 20)->default('pending');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            // One log per book+chapter combo (null chapter = whole-book import)
            $table->unique(['hadith_book_id', 'hadith_chapter_id'], 'unique_book_chapter_log');
            $table->index('status');
        });

        Schema::create('hadith_json_import_logs', function (Blueprint $table) {
            $table->id();
            $table->string('source_file')->unique();
            $table->foreignId('hadith_book_id')->nullable()->constrained('hadith_books')->nullOnDelete();

            $table->unsignedTinyInteger('total_steps')->default(3);
            $table->json('success_steps')->nullable();
            $table->json('failed_steps')->nullable();
            $table->json('failed_items')->nullable();

            $table->string('status', 20)->default('pending');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hadith_json_import_logs');
        Schema::dropIfExists('hadith_verse_import_logs');
        Schema::dropIfExists('hadith_verse_translations');
        Schema::dropIfExists('hadith_verses');
        Schema::dropIfExists('hadith_chapter_translations');
        Schema::dropIfExists('hadith_chapters');
        Schema::dropIfExists('hadith_book_translations');
        Schema::dropIfExists('hadith_books');
        Schema::dropIfExists('hadith_collection_translations');
        Schema::dropIfExists('hadith_collections');
    }
};
