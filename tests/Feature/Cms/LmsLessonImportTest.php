<?php

use App\Models\LmsCourse;
use App\Models\HadithCollection;
use App\Models\ImportLog;
use App\Models\LmsLesson;
use App\Models\LmsLessonContent;
use App\Models\LmsLessonQuestion;
use App\Models\LmsLessonReference;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/** Writes a course with one written and one planned lesson. */
function writeLessonFile(): void
{
    $folder = config('app.lesson_files') . '/test-course';
    File::ensureDirectoryExists($folder);

    File::put("{$folder}/course.json", json_encode([
        'title'    => ['en' => 'Test course'],
        'desc'     => ['en' => 'About'],
        'type'     => 'beginner',
        'sort'     => 1,
        'chapters' => [['slug' => 'first', 'title' => ['en' => 'First'], 'lessons' => [
            ['slug' => 'written', 'title' => ['en' => 'Written', 'ml' => 'എഴുതിയത്']],
            ['slug' => 'planned', 'title' => ['en' => 'Planned']],
        ]]],
    ]));

    $text     = fn(string $notes) => ['desc' => 'Short', 'notes' => ["<p>{$notes}</p>"], 'key_notes' => ['One', 'Two']];
    $question = ['question' => 'Which?', 'options' => ['a', 'b'], 'explanation' => 'Because'];

    File::put("{$folder}/first.json", json_encode(['lessons' => ['written' => [
        'en'         => $text('English'),
        'ml'         => $text('മലയാളം'),
        'references' => [[
            'title'  => ['en' => 'Source', 'ml' => 'ഉറവിടം'],
            'text'   => ['en' => 'Why', 'ml' => 'എന്തുകൊണ്ട്'],
            'hadith' => [['at' => 'sunnah/bukhari/2/100080', 'words' => 'based on five']],
        ]],
        'questions'  => array_fill(0, 3, ['correct' => 1, 'en' => $question, 'ml' => $question]),
    ]]]));
}

beforeEach(function () {
    $this->folder = storage_path('framework/testing/lesson-files');
    config(['app.lesson_files' => $this->folder]);

    $user       = actingAsDeveloper();
    $collection = HadithCollection::create(['type' => 'sunnah', 'slug' => 'bukhari', 'name' => 'Bukhari']);
    $book       = createHadithBook(['hadith_collection_id' => $collection->id, 'number' => '2', 'slug' => 'b2', 'name' => 'Belief']);
    $hadithId   = DB::table('hadith_verses')->insertGetId([
        'hadith_book_id' => $book->id, 'source_key' => '100080', 'hadith_number' => '8', 'text' => 'ar', 'status' => 'Sahih', 'is_active' => true,
    ]);
    DB::table('hadith_verse_translations')->insert([
        'hadith_verse_id' => $hadithId, 'lang' => 'en', 'text' => 'Islam is based on (five) things', 'is_active' => true, 'created_by' => $user->id,
    ]);

    writeLessonFile();
    $this->import = fn() => $this->postJson(route('cms.courses.import'), ['course' => 'test-course']);
});

afterEach(fn() => File::deleteDirectory($this->folder));

it('imports lessons as hidden drafts and adds the outline', function () {
    ($this->import)()->assertOk()->assertJson(['new_count' => 1, 'updated_count' => 0]);

    expect(LmsCourse::sole()->status)->toBeFalse()
        ->and(LmsLesson::count())->toBe(2)
        ->and(LmsLessonContent::where('origin', 'claude')->where('status', false)->count())->toBe(2)
        ->and(LmsLessonReference::sole()->allHadithReferences()->count())->toBe(1)
        ->and(LmsLessonQuestion::count())->toBe(3)
        ->and(ImportLog::sole()->isCompleted())->toBeTrue();
});

it('replaces untouched drafts without doubling them', function () {
    ($this->import)();
    ($this->import)()->assertOk()->assertJson(['new_count' => 0, 'updated_count' => 1]);

    expect(LmsLessonContent::count())->toBe(2)
        ->and(LmsLessonReference::count())->toBe(1)
        ->and(LmsLessonQuestion::count())->toBe(3);
});

it('keeps what staff edited or published', function () {
    ($this->import)();
    LmsLessonContent::where('lang', 'en')->update(['notes' => '<p>Staff</p>', 'origin' => LmsLessonContent::ORIGIN_STAFF]);
    LmsLessonContent::where('lang', 'ml')->update(['status' => true, 'reviewed_at' => now()]);
    LmsLessonQuestion::first()->delete();

    ($this->import)()->assertOk()->assertJson(['updated_count' => 0, 'skipped_count' => 1]);

    expect(LmsLessonContent::where('lang', 'en')->value('notes'))->toBe('<p>Staff</p>')
        ->and(LmsLessonQuestion::count())->toBe(2);
});

/** Changes the written lesson in its file. */
function changeLessonFile(callable $change): void
{
    $path = config('app.lesson_files') . '/test-course/first.json';
    $file = json_decode(File::get($path), true);

    $file['lessons']['written'] = $change($file['lessons']['written']);
    File::put($path, json_encode($file));
}

/** The written lesson as it was before Malayalam. */
function withoutMalayalam(array $lesson): array
{
    unset($lesson['ml'], $lesson['references'][0]['title']['ml'], $lesson['references'][0]['text']['ml']);
    foreach (array_keys($lesson['questions']) as $index) {
        unset($lesson['questions'][$index]['ml']);
    }

    return $lesson;
}

it('imports a lesson that is written in English only', function () {
    changeLessonFile(withoutMalayalam(...));

    ($this->import)()->assertOk()->assertJson(['new_count' => 1]);

    expect(LmsLessonContent::pluck('lang')->all())->toBe(['en']);
});

it('refuses a language that is only started', function () {
    changeLessonFile(fn(array $lesson) => array_diff_key($lesson, ['ml' => 1]));

    expect(implode(' ', ($this->import)()->assertStatus(500)->json('warnings')))->toContain('No Malayalam notes');
});

it('adds a new language to a published lesson without changing its texts', function () {
    $complete = null;
    changeLessonFile(function (array $lesson) use (&$complete) {
        $complete = $lesson;

        return withoutMalayalam($lesson);
    });
    ($this->import)();
    LmsLessonContent::query()->update(['status' => true, 'reviewed_at' => now(), 'notes' => '<p>Staff</p>']);
    $changed = LmsLessonQuestion::first();
    $changed->translations()->update(['question' => 'Changed by staff']);
    changeLessonFile(fn() => $complete);

    ($this->import)()->assertOk()->assertJson(['updated_count' => 1]);

    expect(LmsLessonContent::where('lang', 'en')->value('notes'))->toBe('<p>Staff</p>')
        ->and((bool) LmsLessonContent::where('lang', 'ml')->value('status'))->toBeFalse()
        ->and(collect(LmsLessonReference::sole()->translations)->pluck('lang')->all())->toBe(['en', 'ml'])
        ->and($changed->translations()->count())->toBe(1)
        ->and(LmsLessonQuestion::whereRelation('translations', 'lang', 'ml')->count())->toBe(2);

    ($this->import)()->assertJson(['updated_count' => 1]); // the Malayalam draft again
    expect(LmsLessonQuestion::whereRelation('translations', 'lang', 'ml')->count())->toBe(2);
});

it('adds no references or quiz to a lesson of staff that is online', function () {
    ($this->import)();
    LmsLessonReference::query()->delete();
    LmsLessonQuestion::query()->delete();
    LmsLessonContent::where('lang', 'ml')->delete();
    LmsLessonContent::where('lang', 'en')->update(['status' => true, 'origin' => LmsLessonContent::ORIGIN_STAFF]);

    ($this->import)()->assertOk();

    expect(LmsLessonReference::count())->toBe(0)
        ->and(LmsLessonQuestion::count())->toBe(0)
        ->and((bool) LmsLessonContent::where('lang', 'ml')->value('status'))->toBeFalse();
});

it('refuses a lesson whose hadith is weak or has another text', function (array $hadith, string $reason) {
    DB::table('hadith_verses')->update($hadith);
    DB::table('hadith_verse_translations')->update(['text' => $reason === 'Is the number right?' ? 'Another text' : 'based on five']);

    $response = ($this->import)()->assertStatus(500);

    expect(implode(' ', $response->json('warnings')))->toContain($reason)
        ->and(LmsLessonContent::count())->toBe(0);
})->with([
    'weak'       => [['status' => "Da'if"], 'Only Sahih and Hasan'],
    'other text' => [['status' => 'Sahih'], 'Is the number right?'],
]);

it('refuses hadiths from hadithapi.com', function () {
    HadithCollection::query()->update(['type' => 'hadith']);
    File::replaceInFile('sunnah\\/bukhari', 'hadith\\/bukhari', "{$this->folder}/test-course/first.json");

    $response = ($this->import)()->assertStatus(500);

    expect(implode(' ', $response->json('warnings')))->toContain('not from sunnah.com or Other');
});

it('accepts only courses that have files', function () {
    $this->postJson(route('cms.courses.import'), ['course' => '../other'])->assertUnprocessable()->assertJsonValidationErrors('course');
});

it('needs the permission to add lessons', function () {
    $this->actingAs(App\Models\User::factory()->create(['role' => 'Quran Staff']));

    ($this->import)()->assertForbidden();
});

it('replaces a published lesson whose file changed, and puts it back to review', function () {
    ($this->import)();
    LmsLessonContent::query()->update(['status' => true, 'reviewed_at' => now()]);
    DB::table('lms_lesson_translations')->update(['status' => true]);
    changeLessonFile(function (array $lesson) {
        $lesson['en']['notes'] = ['<p>Islam is built on five (al-Bukhari 8).</p>'];
        $lesson['ml']['notes'] = ['<p>അഞ്ചിന്മേൽ (ബുഖാരി 8).</p>'];

        return $lesson;
    });

    ($this->import)()->assertOk()->assertJson(['updated_count' => 0, 'skipped_count' => 1]); // without the choice: kept
    $this->postJson(route('cms.courses.import'), ['course' => 'test-course', 'replace' => 1])->assertOk()->assertJson(['updated_count' => 1]);

    $lesson = LmsLesson::where('slug', 'written')->first()->load('allTranslations', 'allContents');
    expect(LmsLessonContent::where('lang', 'en')->value('notes'))->toContain('(al-Bukhari 8)')
        ->and(LmsLessonContent::whereNotNull('reviewed_at')->count())->toBe(0)
        ->and($lesson->state('en')->value)->toBe('review')
        ->and(LmsLessonReference::count())->toBe(1)
        ->and(LmsLessonQuestion::count())->toBe(3);
});

it('does not replace an unchanged lesson or one that staff edited', function () {
    ($this->import)();
    LmsLessonContent::query()->update(['status' => true, 'reviewed_at' => now()]);
    $replace = fn() => $this->postJson(route('cms.courses.import'), ['course' => 'test-course', 'replace' => 1]);

    $replace()->assertOk()->assertJson(['updated_count' => 0]);
    expect(LmsLessonContent::where('status', true)->count())->toBe(2);

    LmsLessonContent::where('lang', 'en')->update(['notes' => '<p>Staff</p>', 'origin' => LmsLessonContent::ORIGIN_STAFF]);
    changeLessonFile(fn(array $lesson) => array_replace_recursive($lesson, ['ml' => ['notes' => ['<p>പുതിയത്</p>']]]));

    $replace()->assertOk()->assertJson(['updated_count' => 0]);
    expect(LmsLessonContent::where('lang', 'en')->value('notes'))->toBe('<p>Staff</p>')
        ->and(LmsLessonContent::where('status', true)->count())->toBe(2);
});

it('refuses a citation that is not in the references, uneven citations and school names', function (array $en, array $ml, string $reason) {
    changeLessonFile(fn(array $lesson) => array_replace_recursive($lesson, ['en' => ['notes' => $en], 'ml' => ['notes' => $ml]]));

    expect(implode(' ', ($this->import)()->assertStatus(500)->json('warnings')))->toContain($reason);
})->with([
    'not referenced' => [['<p>Wash (Quran 5:6).</p>'], ['<p>കഴുകുക (ഖുർആൻ 5:6).</p>'], 'which is not in the references'],
    'uneven'         => [['<p>Five (al-Bukhari 8).</p>'], ['<p>അഞ്ച്.</p>'], 'do not cite the same'],
    'school'         => [['<p>The Hanafi view.</p>'], ['<p>അഭിപ്രായം.</p>'], 'names a school'],
]);
