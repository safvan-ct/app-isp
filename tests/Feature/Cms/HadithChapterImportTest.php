<?php

use App\Enums\HadithImportStatus;
use App\Models\HadithBook;
use App\Models\HadithChapter;
use App\Models\HadithCollection;
use App\Models\HadithImportLog;
use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    actingAsDeveloper();
    Http::preventStrayRequests();
    config(['services.sunnah.api_key' => 'sunnah-key', 'services.sunnah.url' => 'https://sunnah.test/v1']);

    $collection = fn(string $type, string $slug, string $name) => HadithCollection::create(compact('type', 'slug', 'name'));

    $this->muslim     = $collection('sunnah', 'muslim', 'Sahih Muslim');
    $this->shamail    = $collection('sunnah', 'shamail', 'Shamail');
    $this->bukhari    = $collection('hadith', 'sahih-bukhari', 'Sahih Bukhari');
    $this->faith      = addBook($this->muslim, '1', 'Faith');
    $this->purity     = addBook($this->muslim, '2', 'Purification');
    $this->look       = addBook($this->shamail, '-8', 'His look');
    $this->revelation = addBook($this->bukhari, '1', 'Revelation');
});

function addBook(HadithCollection $collection, string $number, string $name): HadithBook
{
    return createHadithBook(['hadith_collection_id' => $collection->id, 'number' => $number, 'name' => $name, 'slug' => "{$collection->slug}-{$number}"]);
}

function sunnahChapter(string $id, string $number, ?string $english, ?string $intro = null): array
{
    return ['bookNumber' => '1', 'chapterId' => $id, 'chapter' => [
        ['lang' => 'en', 'chapterNumber' => $number, 'chapterTitle' => $english, 'intro' => $intro, 'ending' => null],
        ['lang' => 'ar', 'chapterNumber' => $number, 'chapterTitle' => 'باب', 'intro' => null, 'ending' => null],
    ]];
}

/** Muslim 1 has four chapters on two pages, Muslim 2 has one, Shamail has none. */
function fakeSunnahChapters(array $instead = []): void
{
    $page = fn(array $chapters, ?int $next = null) => Http::response(['data' => $chapters, 'next' => $next]);

    Http::fake($instead + [
        'sunnah.test/v1/collections/muslim/books/1/chapters?limit=100&page=1' => $page([
            sunnahChapter('1.10', '1', 'Faith', '<p>It &amp; its parts</p>'),
            sunnahChapter('1.20', '1', str_repeat('Long ', 98)),
        ], 2),
        'sunnah.test/v1/collections/muslim/books/1/chapters?limit=100&page=2' => $page([sunnahChapter('2.00', '2', ''), sunnahChapter('5.10', '5B', 'Five B')]),
        'sunnah.test/v1/collections/muslim/books/2/chapters*'                 => $page([sunnahChapter('1.00', '1', 'Virtue of wudu')]),
        'sunnah.test/v1/collections/shamail/books/-8/chapters*'               => $page([]),
    ]);
}

function importChapters(string $type, ?int $collectionId = null, ?int $bookId = null)
{
    return test()->postJson(route('cms.hadith-chapters.import'), ['type' => $type, 'collection_id' => $collectionId, 'book_id' => $bookId]);
}

/** The queue runs at once in tests, so the log is finished when the import was started. */
function chapterLog(): HadithImportLog
{
    return HadithImportLog::latest('id')->first();
}

it('imports the chapters of every book that has them', function () {
    fakeSunnahChapters();
    importChapters('sunnah')->assertAccepted();
    expect(chapterLog()->only('new_count', 'updated_count'))->toBe(['new_count' => 5, 'updated_count' => 0])
        ->and(array_column(chapterLog()->issues, 'refs', 'reason'))->toBe(['The source has no chapters.' => ['Shamail']]);

    $chapters = $this->faith->chapters()->orderBy('sort')->get();
    expect($chapters->pluck('chapter_number')->all())->toBe(['1', '1', '2', '5B'])
        ->and($chapters->pluck('slug')->all())->toBe(['1-10', '1-20', '2', '5-10'])
        ->and(strlen($chapters[1]->name))->toBe(489)
        ->and($chapters[2]->name)->toBe('باب')
        ->and($chapters[2]->translations->pluck('lang')->all())->toBe(['ar'])
        ->and($this->faith->refresh()->chapter_count)->toBe(4)
        ->and($this->look->refresh()->chapter_count)->toBeNull()
        ->and($this->muslim->refresh()->only('book_count', 'chapter_count'))->toBe(['book_count' => 2, 'chapter_count' => 5]);
    $this->assertDatabaseHas('hadith_chapter_translations', ['hadith_chapter_id' => $chapters[0]->id, 'lang' => 'en', 'description' => 'It & its parts']);

    $this->get(route('cms.hadith-import-logs.index'))->assertOk()->assertSee('3 of 3 books done')->assertSee('View the chapters');
    $this->get(route('cms.hadith-chapters.index'))->assertOk()->assertSee('5B');
    $this->getJson('/api/v1/hadith/books/muslim-1/chapters?per_page=2')->assertOk()
        ->assertJsonPath('chapters.data.1.chapter_number', '1')
        ->assertJsonPath('chapters.data.1.slug', '1-20');
});

it('imports one collection or one book, and keeps the choices of staff', function () {
    fakeSunnahChapters();
    importChapters('sunnah', null, $this->purity->id)->assertAccepted();
    expect(HadithImportLog::sole()->only('new_count', 'title', 'hadith_collection_id', 'hadith_book_id', 'total_parts'))
        ->toBe(['new_count' => 1, 'title' => 'Sahih Muslim: Purification', 'hadith_collection_id' => $this->muslim->id, 'hadith_book_id' => $this->purity->id, 'total_parts' => 1]);

    $chapter = HadithChapter::sole();
    $chapter->update(['name' => 'Old', 'sort' => 9, 'slug' => 'wudu', 'is_active' => false]);

    importChapters('sunnah', $this->muslim->id)->assertAccepted();
    expect(chapterLog()->only('new_count', 'updated_count'))->toBe(['new_count' => 4, 'updated_count' => 1])
        ->and($chapter->refresh()->only('name', 'sort', 'slug', 'is_active'))->toBe(['name' => 'Virtue of wudu', 'sort' => 9, 'slug' => 'wudu', 'is_active' => false])
        ->and(HadithChapter::count())->toBe(5);
});

it('saves nothing for a source without chapters', function () {
    importChapters('hadith')->assertAccepted();

    expect(HadithChapter::count())->toBe(0)
        ->and(HadithImportLog::sole()->only('status', 'message'))
        ->toBe(['status' => HadithImportStatus::COMPLETED, 'message' => 'The source has no chapters here. Nothing was saved.']);
});

it('keeps the other books when one fails, and stops when every book fails', function () {
    fakeSunnahChapters(['sunnah.test/v1/collections/muslim/books/2/chapters*' => Http::response([], 500)]);
    importChapters('sunnah', $this->muslim->id)->assertAccepted();
    expect(HadithImportLog::sole()->only('message', 'status', 'done_parts', 'failed_parts'))
        ->toBe(['message' => '1 book(s) failed. New: 4, Updated: 0', 'status' => HadithImportStatus::PARTIAL, 'done_parts' => ['muslim 1'], 'failed_parts' => ['muslim 2']]);
    $this->get(route('cms.hadith-import-logs.index'))->assertSee('Import chapters again');

    foreach (range(3, 12) as $number) {
        addBook($this->muslim, (string) $number, "Book {$number}");
    }
    config(['services.sunnah.api_key' => null]);
    importChapters('sunnah')->assertAccepted();
    $issues = chapterLog()->issues;
    expect(chapterLog()->status)->toBe(HadithImportStatus::FAILED)
        ->and($issues)->toHaveCount(2)
        ->and($issues[0]['reason'])->toBe('SUNNAH_API_KEY is missing in the .env file.')
        ->and($issues[0]['count'])->toBe(5)
        ->and($issues[1]['reason'])->toContain('Stopped after 5 failed books');
});

it('offers the imported books in the dialog, and checks the choice and the permission', function () {
    expect($this->get(route('cms.hadith-chapters.index'))->assertOk()->getContent())
        ->toContain('"hadith":[{"id":' . $this->bukhari->id . ',"name":"Sahih Bukhari","books":[{"id":' . $this->revelation->id . ',"name":"1. Revelation"}]}]');

    importChapters('wiki')->assertJsonValidationErrors('type');
    importChapters('sunnah', $this->bukhari->id)->assertJsonValidationErrors('collection_id');
    importChapters('sunnah', $this->shamail->id, $this->faith->id)->assertJsonValidationErrors('book_id');
    importChapters('sunnah', null, $this->revelation->id)->assertJsonValidationErrors('book_id');
    expect(importChapters('other')->assertUnprocessable()->json('errors.type.0'))->toContain('Run Import Books first');

    $staff = User::factory()->create(['role' => 'Quran Staff']);
    $staff->assignRole('Quran Staff');
    $this->actingAs($staff);
    importChapters('sunnah')->assertForbidden();
    expect(HadithImportLog::count())->toBe(0);
});
