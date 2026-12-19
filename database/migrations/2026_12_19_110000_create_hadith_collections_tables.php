<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SQLite rebuilds hadith_books to change its columns. Inside a transaction it cannot switch
     * foreign keys off, so the rebuild would delete every chapter and hadith.
     */
    public $withinTransaction = false;

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hadith_collections', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->integer('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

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
        });

        Schema::table('hadith_books', function (Blueprint $table) {
            $table->foreignId('hadith_collection_id')->nullable()->after('id')
                ->constrained('hadith_collections')->onDelete('RESTRICT');
        });

        // Collections start empty: the Import button in the CMS fills them and links the books.
        Schema::table('hadith_books', function (Blueprint $table) {
            $table->dropColumn('group');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hadith_books', function (Blueprint $table) {
            $table->string('group')->nullable()->after('status');
        });

        Schema::table('hadith_books', function (Blueprint $table) {
            $table->dropConstrainedForeignId('hadith_collection_id');
        });

        Schema::dropIfExists('hadith_collection_translations');
        Schema::dropIfExists('hadith_collections');
    }
};
