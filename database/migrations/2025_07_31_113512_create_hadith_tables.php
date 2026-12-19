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
            $table->unsignedInteger('book_count')->default(0)->comment('Imported here');
            $table->unsignedInteger('chapter_count')->default(0)->comment('Imported here');
            $table->unsignedInteger('imported_hadith_count')->default(0);
            $table->integer('priority')->default(0);

            $table->boolean('is_active')->default(true);
            $table->boolean('auto_hidden')->nullable()->comment('1 = an import hid it because it has no hadiths, 0 = staff decided after that');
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
            $table->string('writer')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('RESTRICT');

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['hadith_collection_id', 'lang'], 'unique_hadith_collection_lang');
            $table->index('is_active');
            $table->index('created_by');
        });

        // 2. Books: the parts of a collection, such as "Revelation" in Sahih al-Bukhari
        Schema::create('hadith_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hadith_collection_id')->constrained('hadith_collections')->onDelete('RESTRICT');

            $table->string('number', 30)->comment('As the source writes it: 1, 35b, introduction, -8');
            $table->string('slug')->unique()->comment('{type}-{collection}-{number}');
            $table->string('name');
            $table->unsignedInteger('hadith_start')->nullable()->comment('First hadith number, when the source has it');
            $table->unsignedInteger('hadith_end')->nullable();
            $table->unsignedSmallInteger('chapter_count')->nullable()->comment('Imported here, null = none');
            $table->unsignedSmallInteger('hadith_count')->nullable()->comment('According to the source, null = it does not say');
            $table->unsignedSmallInteger('imported_hadith_count')->default(0);
            $table->integer('priority')->default(0);

            $table->boolean('is_active')->default(true);
            $table->boolean('auto_hidden')->nullable()->comment('1 = an import hid it because it has no hadiths, 0 = staff decided after that');
            $table->timestamps();

            $table->unique(['hadith_collection_id', 'number']);
            $table->index('is_active');
        });

        Schema::create('hadith_book_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hadith_book_id')->constrained('hadith_books')->onDelete('CASCADE');
            $table->string('lang');

            $table->string('name');
            $table->string('name_romanized')->nullable();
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

            $table->string('source_key', 30)->nullable()->comment('Id of the chapter at the source: 1.10');
            $table->string('chapter_number', 30)->comment('As the source writes it: 1, 5B. Can repeat in a book');
            $table->string('slug');
            $table->text('name');
            $table->unsignedSmallInteger('hadith_count')->nullable()->comment('Imported here');
            $table->integer('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('auto_hidden')->nullable()->comment('1 = an import hid it because it has no hadiths, 0 = staff decided after that');
            $table->timestamps();

            $table->unique(['hadith_book_id', 'source_key']);
            $table->unique(['hadith_book_id', 'slug']);
            $table->index('is_active');
        });

        Schema::create('hadith_chapter_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hadith_chapter_id')->constrained('hadith_chapters')->onDelete('CASCADE');

            $table->string('lang');
            $table->text('name');
            $table->text('name_romanized')->nullable();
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
            $table->foreignId('hadith_chapter_id')->nullable()->comment('Many books have no chapters')->constrained('hadith_chapters')->nullOnDelete();

            $table->string('source_key', 30)->nullable()->comment('Id of the hadith at the source');
            $table->string('chapter_number', 30)->nullable();
            $table->string('hadith_number', 100)->nullable()->comment('As the source writes it: 1, 8 a. Can repeat in a book');
            $table->text('heading')->nullable();
            $table->longText('text')->nullable();
            $table->unsignedSmallInteger('volume')->nullable();
            $table->text('status')->nullable()->comment('Grading, such as Sahih');
            $table->string('graded_by')->nullable();
            $table->integer('sort')->default(0);

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['hadith_book_id', 'source_key']);
            $table->index(['hadith_book_id', 'hadith_number']);
            $table->index(['hadith_book_id', 'sort']);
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

        // 5. Import log: one row for every run of any hadith import
        Schema::create('import_logs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->comment('ImportType: hadith collections | books | chapters | verses, quran_chapters | quran_verses');
            $table->string('source', 20)->comment('ImportSource: sunnah | hadith | other | alquran');
            $table->string('title')->comment('Readable name, kept when the collection or book is deleted');
            $table->foreignId('hadith_collection_id')->nullable()->constrained('hadith_collections')->nullOnDelete();
            $table->foreignId('hadith_book_id')->nullable()->constrained('hadith_books')->nullOnDelete();
            $table->foreignId('hadith_chapter_id')->nullable()->constrained('hadith_chapters')->nullOnDelete();
            $table->foreignId('quran_chapter_id')->nullable()->constrained('quran_chapters')->nullOnDelete();
            $table->json('languages')->nullable()->comment('Chosen languages of a Quran verse import, null = all');

            $table->string('status', 20)->comment('running | completed | partial | failed');
            $table->unsignedInteger('total_parts')->nullable()->comment('Collections, books or Quran chapters, depending on type');
            $table->json('done_parts')->nullable()->comment('Also used to resume an import');
            $table->json('failed_parts')->nullable();

            $table->unsignedInteger('new_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->text('message')->nullable();
            $table->json('results')->nullable()->comment('[{name, new, updated}], one per collection or Quran chapter');
            $table->json('issues')->nullable()->comment('[{reason, unit, count, refs}]');

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'source', 'title']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('import_logs');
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
