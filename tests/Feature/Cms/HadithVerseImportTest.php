<?php

use App\Enums\ImportStatus;
use App\Models\HadithChapter;
use App\Models\HadithCollection;
use App\Models\ImportLog;
use App\Models\HadithVerse;
use App\Jobs\RunImport;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;

beforeEach(function () {
    actingAsDeveloper();
    Http::preventStrayRequests();
    config([
        'services.sunnah.api_key' => 'sunnah-key',
        'services.sunnah.url'     => 'https://sunnah.test/v1',
        'services.hadith.api_key' => 'hadith-key',
        'services.hadith.hadith'  => 'https://hadithapi.test/hadiths/?apiKey={api_key}',
    ]);

    $book = fn(HadithCollection $collection, string $number, string $name) => createHadithBook([
        'hadith_collection_id' => $collection->id, 'number' => $number, 'name' => $name, 'slug' => "{$collection->slug}-{$number}",
    ]);

    $this->muslim = HadithCollection::create(['type' => 'sunnah', 'slug' => 'muslim', 'name' => 'Sahih Muslim', 'has_books' => true, 'has_chapters' => true]);
    $this->nawawi = HadithCollection::create(['type' => 'sunnah', 'slug' => 'nawawi40', 'name' => 'Nawawi', 'has_books' => true]);
    $this->api    = HadithCollection::create(['type' => 'hadith', 'slug' => 'sahih-muslim', 'name' => 'Muslim', 'has_books' => true]);
    $this->faith  = $book($this->muslim, '1', 'Faith');
    $this->purity = $book($this->muslim, '2', 'Purification');
    $this->forty  = $book($this->nawawi, '1', 'Forty');
    $this->intro  = $book($this->api, '0', 'Introduction');
    $this->empty  = $book($this->api, '9', 'Empty');
    $this->one    = HadithChapter::create(['hadith_book_id' => $this->faith->id, 'source_key' => '1.10', 'chapter_number' => '1', 'slug' => '1-10', 'name' => 'C1']);
});

function sunnahHadith(int $urn, string $number, string $chapterId = '1.10', array $grades = [], string $english = 'Text'): array
{
    $text = fn(string $lang, int $urn, string $body) => [
        'lang' => $lang, 'chapterNumber' => $chapterId === '0.00' ? null : '1', 'chapterTitle' => $chapterId === '0.00' ? null : 'C', 'urn' => $urn, 'body' => $body, 'grades' => $grades,
    ];

    return ['hadithNumber' => $number, 'chapterId' => $chapterId, 'hadith' => [$text('en', $urn, $english), $text('ar', $urn + 100000, '<p>نص</p>')]];
}

/** Muslim 1 has hadiths on two pages, Muslim 2 has one in a chapter that is not imported, Nawawi has no chapters but sends a chapter id, as Shamail does. */
function fakeSunnahHadiths(array $instead = []): void
{
    $page = fn(array $hadiths, ?int $next = null) => Http::response(['data' => $hadiths, 'next' => $next]);

    Http::fake($instead + [
        'sunnah.test/v1/collections/muslim/books/1/hadiths?limit=100&page=1' => $page([
            sunnahHadith(10, '10', grades: [['graded_by' => 'Al-Albani', 'grade' => 'Sahih']], english: "<p>He &amp; she\n said</p>\n<p><b>two</b><br>three</p>"),
            sunnahHadith(20, '8 a'),
        ], 2),
        'sunnah.test/v1/collections/muslim/books/1/hadiths?limit=100&page=2' => $page([sunnahHadith(30, '8 a'), sunnahHadith(40, ''), sunnahHadith(40, '41')]),
        'sunnah.test/v1/collections/muslim/books/2/hadiths*'                 => $page([sunnahHadith(50, '4513, 4514', '7.00')]),
        'sunnah.test/v1/collections/nawawi40/books/1/hadiths*'               => $page([sunnahHadith(60, '1', '1.00')]),
    ]);
}

function importHadiths(string $type, ?int $collectionId = null, ?int $bookId = null)
{
    return test()->postJson(route('cms.hadith-verses.import'), ['type' => $type, 'collection_id' => $collectionId, 'book_id' => $bookId]);
}

/** The queue runs at once in tests, so the log is finished when the import was started. */
function hadithLog(): ImportLog
{
    return ImportLog::latest('id')->first();
}

it('imports the hadiths of every book of sunnah.com', function () {
    fakeSunnahHadiths();
    importHadiths('sunnah')->assertAccepted();
    expect(hadithLog()->only('new_count', 'updated_count', 'skipped_count'))->toBe(['new_count' => 6, 'updated_count' => 0, 'skipped_count' => 1])
        ->and(array_column(hadithLog()->issues, 'refs', 'reason'))->toBe([
            'The source sent some hadiths twice. Only the first one was saved.'                              => ['muslim 1'],
            'Some hadiths have a chapter that is not here yet. Import the chapters, then the hadiths again.' => ['muslim 2'],
        ]);

    $hadiths = $this->faith->verses()->with('translations')->orderBy('sort')->get();
    expect($hadiths->pluck('hadith_number')->all())->toBe(['10', '8 a', '8 a', null])
        ->and($hadiths[0]->only('hadith_chapter_id', 'source_key', 'text', 'status', 'graded_by'))
        ->toBe(['hadith_chapter_id' => $this->one->id, 'source_key' => '100010', 'text' => 'نص', 'status' => 'Sahih', 'graded_by' => 'Al-Albani'])
        ->and($hadiths[0]->translation->text)->toBe("He & she said\n\ntwo\nthree")
        ->and($this->one->refresh()->hadith_count)->toBe(4)
        ->and($this->faith->refresh()->imported_hadith_count)->toBe(4)
        ->and($this->muslim->refresh()->only('book_count', 'chapter_count', 'imported_hadith_count'))->toBe(['book_count' => 2, 'chapter_count' => 1, 'imported_hadith_count' => 5])
        ->and($this->purity->verses()->sole()->only('hadith_chapter_id', 'hadith_number'))->toBe(['hadith_chapter_id' => null, 'hadith_number' => '4513, 4514'])
        ->and(ImportLog::sole()->status)->toBe(ImportStatus::COMPLETED);

    $this->get(route('cms.import-logs.index'))->assertOk()->assertSee('3 of 3 books done')->assertSee('View the hadiths');
    $this->get(route('cms.hadith-verses.index', ['book_id' => $this->faith->id]))->assertOk()->assertSee('Showing 1 to 4 of 4')->assertSee('He &amp; she said', false);
    $this->get(route('cms.hadith-verses.index', ['collection_id' => $this->muslim->id, 'search' => '8']))->assertSee('Showing 1 to 2 of 2');
    $this->get(route('cms.hadith-books.index', ['collection_id' => $this->nawawi->id]))->assertSee(route('cms.hadith-verses.index', ['book_id' => $this->forty->id]));
});

it('imports one book or collection again without touching the choices of staff, and links new chapters', function () {
    fakeSunnahHadiths();
    importHadiths('sunnah', null, $this->purity->id)->assertAccepted();
    $hadith = HadithVerse::sole();
    $hadith->update(['text' => 'Old', 'is_active' => false]);
    $hadith->translations()->first()->update(['narrator' => 'Umar']);
    $chapter = HadithChapter::create(['hadith_book_id' => $this->purity->id, 'source_key' => '7.00', 'chapter_number' => '7', 'slug' => '7', 'name' => 'C7']);

    importHadiths('sunnah', $this->muslim->id)->assertAccepted();
    expect(hadithLog()->only('new_count', 'updated_count'))->toBe(['new_count' => 4, 'updated_count' => 1])
        ->and($hadith->refresh()->only('text', 'is_active', 'hadith_chapter_id'))->toBe(['text' => 'نص', 'is_active' => false, 'hadith_chapter_id' => $chapter->id])
        ->and($hadith->translation->narrator)->toBe('Umar')
        ->and(HadithVerse::count())->toBe(5)
        ->and($this->purity->refresh()->imported_hadith_count)->toBe(1)
        ->and($this->muslim->refresh()->imported_hadith_count)->toBe(5);
});

it('imports from hadithapi.com, where book 0 gives the whole collection and an empty book gives 404', function () {
    $hadith = fn(int $id, int $book) => [
        'id' => $id, 'hadithNumber' => (string) $id, 'englishNarrator' => 'Narrated Umar:', 'hadithEnglish' => 'One', 'hadithArabic' => 'نص',
        'headingArabic' => 'باب', 'headingEnglish' => 'H', 'volume' => '1', 'status' => 'sahih', 'chapter' => ['id' => 100 + $book, 'chapterNumber' => $book],
    ];
    Sleep::fake();
    // The source refuses the first request for each page, as it does after 60 requests in a minute.
    Http::fake([
        '*book=sahih-muslim&chapter=0&paginate=200&page=1' => Http::sequence()->push([], 429, ['Retry-After' => 7])
            ->push(['hadiths' => ['last_page' => 2, 'data' => [$hadith(1, 0), $hadith(5, 3)]]]),
        '*book=sahih-muslim&chapter=0&paginate=200&page=2' => Http::sequence()->push([], 429)
            ->push(['hadiths' => ['last_page' => 2, 'data' => [$hadith(2, 0)]]]),
        '*chapter=9&*'                                     => Http::response(['message' => 'Hadiths not found.'], 404),
    ]);

    importHadiths('hadith')->assertAccepted();
    expect(hadithLog()->only('status', 'new_count'))->toBe(['status' => ImportStatus::COMPLETED, 'new_count' => 2])
        ->and(array_column(hadithLog()->issues, 'refs', 'reason'))->toBe(['1 book without hadiths hidden.' => ['Muslim']]);
    Sleep::assertSequence([Sleep::for(7)->seconds(), Sleep::for(60)->seconds()]);
    Http::assertSentCount(5);

    $first = HadithVerse::with('translations')->orderBy('sort')->first();
    expect(HadithVerse::pluck('hadith_number')->all())->toBe(['1', '2'])
        ->and($first->only('volume', 'status', 'heading'))->toBe(['volume' => 1, 'status' => 'Sahih', 'heading' => 'باب'])
        ->and($first->translation->only('narrator', 'heading', 'text'))->toBe(['narrator' => 'Narrated Umar:', 'heading' => 'H', 'text' => 'One'])
        ->and($this->intro->refresh()->only('hadith_count', 'imported_hadith_count'))->toBe(['hadith_count' => null, 'imported_hadith_count' => 2])
        ->and($this->intro->hadithTotal())->toBe(2);
});

it('imports from a JSON file', function () {
    $collection = HadithCollection::create(['type' => 'other', 'slug' => 'sunan-al-darimi', 'name' => 'Darimi', 'has_books' => true]);
    $book       = createHadithBook(['hadith_collection_id' => $collection->id, 'number' => '1', 'name' => 'Purification', 'slug' => 'darimi-1']);

    importHadiths('other')->assertAccepted();
    expect(hadithLog()->new_count)->toBe(510)
        ->and($book->verses()->orderBy('sort')->first()->hadith_number)->toBe('1');

    // Without chapters the API lists the hadiths of the book.
    $this->getJson('/api/v1/hadith/books/darimi-1/hadiths?per_page=2&translation=en')->assertOk()
        ->assertJsonCount(2, 'verses.data')
        ->assertJsonPath('book.slug', 'darimi-1')
        ->assertJsonPath('verses.data.1.hadith_number', '2')
        ->assertJsonPath('verses.data.1.hadith_chapter_id', null)
        ->assertJsonPath('verses.data.1.graded_by', null);
    $this->getJson('/api/v1/hadith/books/darimi-1/hadiths/3')->assertOk()->assertJsonPath('chapter', null);
    $this->getJson('/api/v1/hadith/books/nothing/hadiths')->assertNotFound();
    $this->getJson('/api/v1/hadith/books/darimi-1/hadiths?per_page=0')->assertUnprocessable();
});

it('hides the hadiths of a chapter that is switched off', function () {
    fakeSunnahHadiths();
    importHadiths('sunnah', null, $this->faith->id)->assertAccepted();
    $url = '/api/v1/hadith/books/muslim-1/hadiths';
    $this->getJson("{$url}/8%20a")->assertOk()->assertJsonPath('chapter.slug', '1-10');

    $this->one->update(['is_active' => false]);
    $this->getJson("{$url}/8%20a")->assertNotFound();
    $this->getJson($url)->assertOk()->assertJsonCount(0, 'verses.data');
});

it('keeps the other books when one fails, and never shows the key', function () {
    fakeSunnahHadiths(['sunnah.test/v1/collections/muslim/books/2/hadiths*' => Http::response([], 500)]);
    importHadiths('sunnah', $this->muslim->id)->assertAccepted();
    expect(ImportLog::sole()->only('message', 'status', 'done_parts', 'failed_parts'))
        ->toBe(['message' => '1 book(s) failed. New: 4, Updated: 0', 'status' => ImportStatus::PARTIAL, 'done_parts' => ['muslim 1'], 'failed_parts' => ['muslim 2']])
        ->and($this->muslim->refresh()->imported_hadith_count)->toBe(4);
    $this->get(route('cms.import-logs.index'))->assertSee('Import hadiths again');

    Http::fake(['hadithapi.test/*' => Http::failedConnection('Timeout for https://hadithapi.test/?apiKey=hadith-key')]);
    importHadiths('hadith')->assertAccepted();
    expect(hadithLog()->status)->toBe(ImportStatus::FAILED)
        ->and(json_encode(ImportLog::all()->toArray()))->not->toContain('hadith-key');
});

it('hides what has no hadiths, shows it again when they arrive, and keeps the choice of staff', function () {
    $state  = fn($model) => $model->refresh()->only('is_active', 'auto_hidden');
    $hidden = ['is_active' => false, 'auto_hidden' => true];
    $shown  = ['is_active' => true, 'auto_hidden' => null];
    $hadith = ['id' => 1, 'hadithNumber' => '1', 'hadithArabic' => 'نص', 'hadithEnglish' => 'One', 'chapter' => ['chapterNumber' => 0]];
    $chapter = HadithChapter::create(['hadith_book_id' => $this->faith->id, 'source_key' => '9.00', 'chapter_number' => '9', 'slug' => '9', 'name' => 'C9']);

    fakeSunnahHadiths([
        'sunnah.test/v1/collections/muslim/books/2/hadiths*' => Http::response([], 500),
        'hadithapi.test/*chapter=0&*' => Http::sequence()->push([], 404)->push(['hadiths' => ['last_page' => 1, 'data' => [$hadith]]]),
        'hadithapi.test/*chapter=9&*' => Http::response([], 404),
    ]);

    // One book tells nothing about the collection.
    importHadiths('hadith', null, $this->empty->id)->assertAccepted();
    expect($state($this->empty))->toBe($hidden)->and($state($this->api))->toBe($shown);

    importHadiths('hadith')->assertAccepted();
    expect($state($this->intro))->toBe($hidden)->and($state($this->api))->toBe($hidden);
    $this->get(route('cms.hadith-books.index', ['collection_id' => $this->api->id]))->assertOk()->assertSee('data-auto-hidden', false);

    $this->patchJson(route('cms.hadith-books.status', $this->empty->id))->assertOk();
    importHadiths('hadith')->assertAccepted();
    expect($state($this->intro))->toBe($shown)
        ->and($state($this->api))->toBe($shown)
        ->and($state($this->empty))->toBe(['is_active' => true, 'auto_hidden' => false]);

    // A failed book is not an empty book.
    importHadiths('sunnah')->assertAccepted();
    expect($state($chapter))->toBe($hidden)
        ->and($state($this->one))->toBe($shown)
        ->and($state($this->purity))->toBe($shown)
        ->and($state($this->muslim))->toBe($shown);
});

it('waits for the queue worker, refuses a second start, and does not stay open when the job crashes', function () {
    Queue::fake();
    importHadiths('sunnah', $this->muslim->id)->assertAccepted()->assertJson(['message' => 'Import started: Sahih Muslim', 'log_id' => hadithLog()->id]);
    expect(hadithLog()->status)->toBe(ImportStatus::QUEUED);
    Queue::assertPushed(RunImport::class, fn(RunImport $job) => $job->logId === hadithLog()->id);

    expect(importHadiths('sunnah')->assertUnprocessable()->json('errors.type.0'))->toContain('already being imported');
    $this->get(route('cms.import-logs.index'))->assertOk()->assertSee('Waiting')->assertDontSee('queue:work');
    $this->travel(2)->minutes();
    $this->get(route('cms.import-logs.index'))->assertSee(RunImport::WORKER_COMMAND);

    (new RunImport(hadithLog()->id))->failed(new LogicException('Broken'));
    expect(hadithLog()->status)->toBe(ImportStatus::FAILED);
    importHadiths('sunnah')->assertAccepted();
});

it('gives the same result in several short steps', function () {
    // One group of five books per step.
    config(['queue.import_step_seconds' => 0]);
    foreach (range(3, 12) as $number) {
        createHadithBook(['hadith_collection_id' => $this->muslim->id, 'number' => (string) $number, 'name' => "Book {$number}", 'slug' => "muslim-{$number}"]);
    }
    fakeSunnahHadiths([
        'sunnah.test/v1/collections/muslim/books/4/hadiths*'  => Http::response([], 500),
        'sunnah.test/v1/collections/muslim/books/12/hadiths*' => Http::response(['data' => [sunnahHadith(70, '70')], 'next' => null]),
        'sunnah.test/v1/collections/muslim/books/*'           => function ($request) {
            // The books 1 and 2 have their own answers.
            return preg_match('#/books/[12]/#', $request->url()) ? null : Http::response(['data' => [], 'next' => null]);
        },
    ]);

    importHadiths('sunnah')->assertAccepted();

    $log   = hadithLog();
    $notes = array_column($log->issues, 'count', 'reason');
    expect($log->only('new_count', 'status', 'failed_parts'))->toBe(['new_count' => 7, 'status' => ImportStatus::PARTIAL, 'failed_parts' => ['muslim 4']])
        ->and($log->done_parts)->toHaveCount(12)
        ->and($log->results)->toBe([['name' => 'Sahih Muslim', 'new' => 6, 'updated' => 0], ['name' => 'Nawawi', 'new' => 1, 'updated' => 0]])
        // Books 3 and 5 to 11, spread over three steps.
        ->and($notes)->toHaveKey('8 books without hadiths hidden.')
        ->and($this->muslim->refresh()->only('is_active', 'imported_hadith_count'))->toBe(['is_active' => true, 'imported_hadith_count' => 6]);
});

it('continues an import that was cut off, and never runs it twice', function () {
    fakeSunnahHadiths();
    $log = ImportLog::create([
        'type'       => 'verses', 'source'     => 'sunnah', 'title'        => 'Sahih Muslim', 'hadith_collection_id' => $this->muslim->id, 'status' => 'running', 'total_parts' => 2,
        'done_parts' => ['muslim 1'], 'new_count' => 4, 'results'  => [['name' => 'Sahih Muslim', 'new' => 4, 'updated' => 0]],
        'created_by' => auth()->id(), 'started_at' => now(),
    ]);

    // Another worker is busy with it.
    $lock = Cache::lock("import-{$log->id}", 60);
    $lock->get();
    RunImport::dispatch($log->id);
    expect($log->refresh()->status)->toBe(ImportStatus::RUNNING);
    Http::assertNothingSent();

    $lock->release();
    RunImport::dispatch($log->id);
    expect($log->refresh()->only('status', 'new_count', 'done_parts', 'results'))->toBe([
        'status'  => ImportStatus::COMPLETED, 'new_count' => 5, 'done_parts' => ['muslim 1', 'muslim 2'],
        'results' => [['name' => 'Sahih Muslim', 'new' => 5, 'updated' => 0]],
    ]);
    Http::assertSentCount(1);

    // A step that is left over in the queue does nothing.
    RunImport::dispatch($log->id);
    Http::assertSentCount(1);
});

it('checks the choice and the permission', function () {
    importHadiths('wiki')->assertJsonValidationErrors('type');
    importHadiths('sunnah', $this->api->id)->assertJsonValidationErrors('collection_id');
    importHadiths('sunnah', $this->nawawi->id, $this->faith->id)->assertJsonValidationErrors('book_id');
    importHadiths('other')->assertJsonValidationErrors('type');

    $staff = User::factory()->create(['role' => 'Quran Staff']);
    $staff->assignRole('Quran Staff');
    $this->actingAs($staff);
    importHadiths('sunnah')->assertForbidden();
    expect(ImportLog::count())->toBe(0);
});
