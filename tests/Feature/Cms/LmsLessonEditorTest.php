<?php

use App\Models\LmsCourse;
use App\Models\HadithVerse;
use App\Models\LmsLessonContent;
use App\Models\LmsLessonQuestion;
use App\Models\LmsLessonReference;
use App\Models\QuranChapter;
use App\Models\QuranVerse;
use App\Models\User;

beforeEach(function () {
    actingAsDeveloper();

    $this->course  = LmsCourse::create(['slug' => 'islam', 'type' => 'beginner', 'status' => true]);
    $this->chapter = $this->course->chapters()->create(['slug' => 'intro', 'status' => true]);
    $this->lesson  = $this->chapter->lessons()->create(['slug' => 'meaning', 'status' => true]);
    foreach ([$this->course, $this->chapter] as $parent) {
        $parent->allTranslations()->create(['lang' => 'en', 'title' => 'T']);
    }

    $this->language = fn(string $action = 'update', string $lang = 'en') => route("cms.lessons.languages.$action", [$this->lesson, $lang]);
});

it('creates a course, chapter and lesson from their titles', function () {
    $this->postJson(route('cms.courses.store'), ['type' => 'beginner', 'titles' => ['en' => 'Good Manners', 'ml' => 'സ്വഭാവം']])->assertOk();
    $course = LmsCourse::where('slug', 'good-manners')->sole();
    expect($course->status)->toBeFalse()->and($course->allTranslations()->count())->toBe(2);

    $this->postJson(route('cms.chapters.store'), ['course_id' => $course->id, 'titles' => ['en' => 'Parents']])->assertOk();
    $this->postJson(route('cms.lessons.store'), ['chapter_id' => $course->chapters()->value('id'), 'titles' => ['en' => 'Respect']])->assertOk();
    $this->postJson(route('cms.lessons.store'), ['chapter_id' => $course->chapters()->value('id')])->assertJsonValidationErrors('slug');

    $this->get(route('cms.courses.index'))->assertOk()->assertSee('Good Manners');
    $this->get(route('cms.courses.show', $course))->assertOk()->assertSeeInOrder(['Parents', 'Respect', 'English: not written']);
    $this->get(route('cms.lessons.index'))->assertOk()->assertSee('Respect');
    $this->get(route('cms.chapters.index', $course->id))->assertRedirect(route('cms.courses.show', $course->id));
});

it('keeps a lesson slug unique in the whole course', function () {
    $second = $this->course->chapters()->create(['slug' => 'second']);

    $this->postJson(route('cms.lessons.store'), ['chapter_id' => $second->id, 'slug' => 'meaning'])->assertJsonValidationErrors('slug');
    $this->putJson(route('cms.lessons.update', $this->lesson), ['slug' => 'meaning', 'titles' => ['en' => 'New title']])->assertOk();
});

it('shows a language to visitors only after it is published', function () {
    $api = '/api/v1/lessons/meaning?translation=en';

    $this->patchJson(($this->language)('publish'))->assertStatus(422);
    $this->putJson(($this->language)(), ['title' => 'Meaning of Islam', 'notes' => '<p>Text</p>', 'key_notes' => [['title' => 'Peace'], ['title' => '']]])->assertOk();
    $this->getJson($api)->assertNotFound();
    $this->getJson('/api/v1/courses/islam?translation=en')->assertOk()->assertJsonCount(0, 'data.modules.0.lessons');

    $this->patchJson(($this->language)('publish'))->assertOk();
    $this->getJson($api)->assertOk()->assertJsonPath('data.content.notes', '<p>Text</p>')->assertJsonCount(1, 'data.content.key_notes');
    $this->getJson('/api/v1/courses/islam?translation=en')->assertJsonCount(1, 'data.modules.0.lessons');
    $this->getJson('/api/v1/lessons/meaning?translation=ml')->assertNotFound();
    expect(LmsLessonContent::sole())->reviewed_by->toBe(auth()->id())->reviewed_at->not->toBeNull();

    $this->deleteJson(route('cms.lessons.destroy', $this->lesson))->assertStatus(422);
    $this->deleteJson(route('cms.chapters.destroy', $this->chapter))->assertStatus(422);

    $this->patchJson(($this->language)('unpublish'))->assertOk();
    $this->getJson($api)->assertNotFound();
    $this->deleteJson(route('cms.lessons.destroy', $this->lesson))->assertOk();
});

it('removes scripts from the notes and refuses unsafe links', function () {
    $this->putJson(($this->language)(), ['title' => 'T', 'notes' => '<p onclick="x()">A</p><script>alert(1)</script><a href="javascript:x()">b</a>'])->assertOk();
    expect(LmsLessonContent::sole()->notes)->toContain('<p>A</p>')->not->toContain('script', 'onclick');

    $this->putJson(($this->language)(), ['title' => 'T', 'video_url' => 'javascript:alert(1)'])->assertJsonValidationErrors('video_url');
    $this->putJson('/cms/lessons/' . $this->lesson->id . '/languages/xx', ['title' => 'T'])->assertNotFound();
});

it('adds references with verses and hadiths, and finds them by number and by words', function () {
    $surah = QuranChapter::create(['slug' => 'al-baqara', 'name' => 'البقرة', 'revelation' => 'Medinan', 'no_of_verses' => 3]);
    foreach ([1, 2, 3] as $number) {
        QuranVerse::create(['quran_chapter_id' => $surah->id, 'number_in_chapter' => $number, 'text' => "آية {$number}", 'juz' => 1, 'manzil' => 1]);
    }
    $hadith = HadithVerse::create(['hadith_book_id' => createHadithBook(['slug' => 'b', 'name' => 'B'])->id, 'source_key' => '1', 'hadith_number' => '8', 'text' => 'نص', 'status' => 'Sahih']);
    $hadith->translations()->create(['lang' => 'en', 'text' => 'Islam is built on five', 'created_by' => auth()->id()]);

    $this->postJson(route('cms.lessons.references.store', $this->lesson), ['translations' => ['en' => ['text' => 'no title']]])->assertJsonValidationErrors('translations');
    $this->postJson(route('cms.lessons.references.store', $this->lesson), ['translations' => ['en' => ['title' => 'Five pillars', 'text' => 'Why']]])->assertOk();
    $reference = LmsLessonReference::sole();

    $this->postJson(route('cms.lessons.verses.store', $reference), ['surah_id' => $surah->id, 'verse_no' => 4])->assertJsonValidationErrors('verse_no');
    $this->postJson(route('cms.lessons.verses.store', $reference), ['surah_id' => $surah->id, 'verse_no' => 2, 'verse_to' => 3])->assertOk();
    $this->postJson(route('cms.lessons.hadiths.store', $reference), ['hadith_verse_id' => $hadith->id])->assertOk();

    $this->get(route('cms.lessons.manage', $this->lesson))->assertOk()
        ->assertSee("{$surah->id}:2-3")->assertSee('آية 3')->assertDontSee('آية 1')->assertSee('Islam is built on five');

    $search = fn(string $in, string $text) => $this->getJson(route("cms.lessons.search.$in", ['text' => $text]))->assertOk();
    $search('quran', "{$surah->id}:1-2")->assertJsonCount(2);
    $search('quran', 'al baqara 3')->assertJsonPath('0.verse_no', 3);
    $search('hadith', 'collection 8')->assertJsonPath('0.hadith_verse_id', $hadith->id);
    $search('hadith', 'five islam')->assertJsonCount(1);
    $search('hadith', 'five prayers')->assertJsonCount(0);
});

it('saves quiz questions in all languages with one right answer', function () {
    $url = route('cms.lessons.questions.store', $this->lesson);
    $en  = ['question' => 'How many pillars?', 'options' => ['Four', 'Five', 'Six']];

    $this->postJson($url, ['correct_option' => 1, 'translations' => ['en' => $en, 'ml' => ['question' => '', 'options' => ['', '', '']]]])->assertOk();
    $question = LmsLessonQuestion::sole();
    expect($question->translations)->toHaveCount(1);

    $this->postJson($url, ['correct_option' => 3, 'translations' => ['en' => $en]])->assertJsonValidationErrors('correct_option');
    $this->postJson($url, ['correct_option' => 0, 'translations' => ['en' => ['question' => 'Q', 'options' => ['a', 'a']]]])->assertJsonValidationErrors('translations');
    $this->postJson($url, ['correct_option' => 0, 'translations' => ['en' => $en, 'ml' => ['question' => 'Q', 'options' => ['a', 'b']]]])->assertJsonValidationErrors('translations');

    $this->putJson(route('cms.lessons.questions.update', $question), ['correct_option' => 2, 'translations' => ['en' => $en, 'ml' => ['question' => 'Q', 'options' => ['a', 'b', 'c']]]])->assertOk();
    expect($question->refresh()->correct_option)->toBe(2)->and($question->translations()->count())->toBe(2);

    $this->deleteJson(route('cms.lessons.questions.destroy', $question))->assertOk();
    expect(LmsLessonQuestion::count())->toBe(0);
});

it('marks a lesson of Claude as edited when staff change it', function (Closure $change) {
    $this->lesson->allContents()->create(['lang' => 'ml', 'notes' => 'n', 'origin' => LmsLessonContent::ORIGIN_CLAUDE, 'status' => false]);

    $change($this)->assertOk();

    expect(LmsLessonContent::where('lang', 'ml')->value('origin'))->toBe(LmsLessonContent::ORIGIN_STAFF);
})->with([
    'text'      => [fn($t) => $t->putJson(($t->language)('update', 'ml'), ['title' => 'T', 'notes' => 'new'])],
    'reference' => [fn($t) => $t->postJson(route('cms.lessons.references.store', $t->lesson), ['translations' => ['en' => ['title' => 'R']]])],
    'question'  => [fn($t) => $t->postJson(route('cms.lessons.questions.store', $t->lesson), ['correct_option' => 0, 'translations' => ['en' => ['question' => 'Q', 'options' => ['a', 'b']]]])],
]);

it('refuses staff without the permission', function () {
    $user = User::factory()->create(['role' => 'Quran Staff']);
    $user->assignRole('Quran Staff');
    $this->actingAs($user);

    $this->putJson(($this->language)(), ['title' => 'T'])->assertForbidden();
    $this->patchJson(($this->language)('publish'))->assertForbidden();
    $this->getJson(route('cms.lessons.search.hadith', ['text' => 'peace']))->assertForbidden();
});
