<?php

/**
 * Every unique key an admin can hit must fail validation (422), never reach the database (500).
 */

use App\Models\Chapter;
use App\Models\Course;
use App\Models\HadithBook;
use App\Models\HadithChapter;
use App\Models\HadithCollection;
use App\Models\HadithVerse;
use App\Models\Lesson;
use App\Models\QuranChapter;
use App\Models\QuranVerse;
use App\Models\Settings;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    actingAsDeveloper();

    $this->surah   = QuranChapter::create(['name' => 'S1', 'slug' => 's1', 'no_of_verses' => 1, 'revelation' => 'Meccan']);
    $this->surah2  = QuranChapter::create(['name' => 'S2', 'slug' => 's2', 'no_of_verses' => 1, 'revelation' => 'Meccan']);
    $this->ayah    = QuranVerse::create(['quran_chapter_id' => $this->surah->id, 'number_in_chapter' => 1, 'text' => 'a', 'juz' => 1, 'manzil' => 1]);
    $this->collection = HadithCollection::create(['type' => 'other', 'name' => 'C', 'slug' => 'c']);
    $this->book    = createHadithBook(['name' => 'B', 'slug' => 'b']);
    $this->hadithChapter  = HadithChapter::create(['hadith_book_id' => $this->book->id, 'chapter_number' => 1, 'slug' => 'c1', 'name' => 'C1']);
    $this->hadithChapter2 = HadithChapter::create(['hadith_book_id' => $this->book->id, 'chapter_number' => 2, 'slug' => 'c2', 'name' => 'C2']);
    $this->verse   = HadithVerse::create(['hadith_book_id' => $this->book->id, 'hadith_chapter_id' => $this->hadithChapter->id, 'hadith_number' => 1, 'text' => 'a']);
    $this->verse2  = HadithVerse::create(['hadith_book_id' => $this->book->id, 'hadith_chapter_id' => $this->hadithChapter->id, 'hadith_number' => 2, 'text' => 'b']);
    $this->course  = Course::create(['slug' => 'course', 'type' => 'beginner']);
    $this->chapter = Chapter::create(['course_id' => $this->course->id, 'slug' => 'chapter']);
    $this->lesson  = Lesson::create(['chapter_id' => $this->chapter->id, 'slug' => 'lesson']);
});

it('rejects a second translation in the same language', function (string $route, Closure $payload) {
    $data = $payload($this);

    // Translation stores answer with JSON (courses) or a redirect (Quran, Hadith); both are below 400.
    expect($this->postJson(route("cms.$route.store"), $data)->status())->toBeLessThan(400);
    $this->postJson(route("cms.$route.store"), $data)->assertUnprocessable()->assertJsonValidationErrors('lang');

    // Another language is fine.
    expect($this->postJson(route("cms.$route.store"), ['lang' => 'ml'] + $data)->status())->toBeLessThan(400);
})->with([
    'quran chapter'  => ['quran-chapter-translations', fn($t) => ['quran_chapter_id' => $t->surah->id, 'lang' => 'en', 'name' => 'N', 'name_tr' => 'N']],
    'quran verse'    => ['quran-verse-translations', fn($t) => ['quran_verse_id' => $t->ayah->id, 'lang' => 'en', 'text' => 'T']],
    'hadith collection' => ['hadith-collection-translations', fn($t) => ['hadith_collection_id' => $t->collection->id, 'lang' => 'en', 'name' => 'N']],
    'hadith book'    => ['hadith-book-translations', fn($t) => ['hadith_book_id' => $t->book->id, 'lang' => 'en', 'name' => 'N']],
    'hadith chapter' => ['hadith-chapter-translations', fn($t) => ['hadith_chapter_id' => $t->hadithChapter->id, 'lang' => 'en', 'name' => 'N']],
    'hadith verse'   => ['hadith-verse-translations', fn($t) => ['hadith_verse_id' => $t->verse->id, 'lang' => 'en', 'text' => 'T']],
    'course'         => ['course-translations', fn($t) => ['course_id' => $t->course->id, 'lang' => 'en', 'title' => 'T']],
    'chapter'        => ['chapter-translations', fn($t) => ['chapter_id' => $t->chapter->id, 'lang' => 'en', 'title' => 'T']],
    'lesson'         => ['lesson-translations', fn($t) => ['lesson_id' => $t->lesson->id, 'lang' => 'en', 'title' => 'T']],
]);

it('rejects duplicate quran and hadith identifiers but accepts an unchanged record', function () {
    $this->putJson(route('cms.quran-chapters.update', $this->surah2->id), ['name' => 'S1', 'no_of_verses' => 1, 'revelation' => 'Meccan'])->assertJsonValidationErrors('name');
    $this->putJson(route('cms.hadith-chapters.update', $this->hadithChapter2->id), ['name' => 'X', 'slug' => 'c1', 'chapter_number' => '1'])->assertJsonValidationErrors('slug');
    $this->putJson(route('cms.hadith-chapters.update', $this->hadithChapter2->id), ['name' => 'X', 'slug' => 'c2', 'chapter_number' => '1'])->assertOk();
    $this->putJson(route('cms.hadith-verses.update', $this->verse2->id), ['text' => 'x', 'hadith_number' => '1'])->assertOk(); // sources repeat numbers
    $this->putJson(route('cms.hadith-verses.update', $this->verse2->id), ['text' => 'x', 'hadith_number' => '8 a'])->assertOk();
});

it('rejects duplicate course, chapter and lesson slugs, also when an id is posted', function () {
    $this->postJson(route('cms.courses.store'), ['id' => $this->course->id, 'slug' => 'course', 'type' => 'beginner'])->assertJsonValidationErrors('slug');
    $this->postJson(route('cms.chapters.store'), ['id' => $this->chapter->id, 'course_id' => $this->course->id, 'slug' => 'chapter'])->assertJsonValidationErrors('slug');
    $this->postJson(route('cms.lessons.store'), ['id' => $this->lesson->id, 'chapter_id' => $this->chapter->id, 'slug' => 'lesson'])->assertJsonValidationErrors('slug');
});

it('allows one lesson content per language', function () {
    $url  = route('cms.lessons.contents.store', $this->lesson->id);
    $data = ['lesson_id' => $this->lesson->id, 'lang' => 'en', 'notes' => 'n'];

    $this->postJson($url, $data)->assertOk();
    $this->postJson($url, $data)->assertJsonValidationErrors('lang');
    $this->postJson($url, ['lang' => 'ml'] + $data)->assertOk();
});

it('compares setting keys and permission names in lowercase', function () {
    Settings::create(['key' => 'site_name', 'value' => 'x']);
    Permission::create(['name' => 'view things']);

    $this->postJson(route('cms.settings.store'), ['key' => 'SITE_NAME', 'value' => 'y'])->assertJsonValidationErrors('key');
    $this->postJson(route('cms.permissions.store'), ['name' => 'View Things'])->assertJsonValidationErrors('name');
});

it('returns 404 when toggling a record that does not exist', function (string $route) {
    $this->patchJson(route("cms.$route.status", 999999))->assertNotFound();
})->with([
    'quran-chapters', 'quran-chapter-translations', 'quran-verses', 'quran-verse-translations',
    'hadith-collections', 'hadith-collection-translations', 'hadith-books', 'hadith-book-translations', 'hadith-chapters', 'hadith-chapter-translations',
    'hadith-verses', 'hadith-verse-translations', 'courses', 'chapters', 'lessons',
]);
