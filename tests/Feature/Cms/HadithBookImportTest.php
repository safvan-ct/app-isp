<?php

use App\Enums\ImportStatus;
use App\Models\HadithBook;
use App\Models\HadithCollection;
use App\Models\ImportLog;
use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    actingAsDeveloper();
    Http::preventStrayRequests();
    config([
        'services.hadith.api_key' => 'hadith-key',
        'services.hadith.chapter' => 'https://hadithapi.test/{book_slug}/chapters?apiKey={api_key}',
        'services.sunnah.api_key' => 'sunnah-key',
        'services.sunnah.url'     => 'https://sunnah.test/v1',
    ]);

    $add = fn(string $type, string $slug, string $name) => HadithCollection::create(compact('type', 'slug', 'name'));

    $this->shamail = $add('sunnah', 'shamail', "Ash-Shama'il");
    $this->empty   = $add('sunnah', 'malik', 'Muwatta Malik');
    $this->bukhari = $add('hadith', 'sahih-bukhari', 'Sahih Bukhari');
    $this->darimi  = $add('other', 'sunan-al-darimi', 'Sunan al-Darimi');
    $add('other', 'by-hand', 'Added by hand');
});

function sunnahBook(string $number, string $name, int $start = 1): array
{
    return [
        'bookNumber' => $number, 'hadithStartNumber' => $start, 'hadithEndNumber' => $start + 4, 'numberOfHadith' => 5,
        'book' => [['lang' => 'en', 'name' => $name], ['lang' => 'ar', 'name' => " {$name} عربي "]],
    ];
}

function fakeSunnahBooks(): void
{
    Http::fake([
        'sunnah.test/v1/collections/shamail/books?limit=50&page=1' => Http::response(['data' => [sunnahBook('8', 'Eight', 10), sunnahBook('-8', 'Eight b', 15)], 'next' => 2]),
        'sunnah.test/v1/collections/shamail/books?limit=50&page=2' => Http::response(['data' => [sunnahBook('9', 'Nine', 20), sunnahBook('introduction', 'Introduction')], 'next' => null]),
        'sunnah.test/v1/collections/malik/books?limit=50&page=1'   => Http::response(['data' => [], 'next' => null]),
    ]);
}

function importBooks(string $type, ?int $collectionId = null)
{
    return test()->postJson(route('cms.hadith-books.import'), ['type' => $type, 'collection_id' => $collectionId]);
}

it('offers the imported collections of each source in the dialog', function () {
    $options = $this->get(route('cms.hadith-books.index'))->assertOk()->getContent();

    expect($options)->toContain('const importOptions = {"sunnah":[{"id":' . $this->shamail->id . ',')
        ->toContain('"hadith":[{"id":' . $this->bukhari->id . ',"name":"Sahih Bukhari"}]');
});

it('imports the books of every collection of a source', function () {
    fakeSunnahBooks();
    importBooks('sunnah')->assertOk()->assertJson(['status' => true, 'new_count' => 4, 'updated_count' => 0]);

    $books = HadithBook::orderBy('priority')->get();
    expect($books->pluck('slug')->all())->toBe(['sunnah-shamail-introduction', 'sunnah-shamail-8', 'sunnah-shamail-8b', 'sunnah-shamail-9'])
        ->and($books[2]->only('number', 'name', 'hadith_start', 'hadith_end', 'hadith_count'))
        ->toBe(['number' => '-8', 'name' => 'Eight b', 'hadith_start' => 15, 'hadith_end' => 19, 'hadith_count' => 5])
        ->and($books[2]->translations->pluck('name', 'lang')->all())->toBe(['en' => 'Eight b', 'ar' => 'Eight b عربي']);

    expect($this->shamail->refresh()->book_count)->toBe(4);

    $log = ImportLog::sole();
    expect($log->only('title', 'hadith_collection_id', 'status', 'total_parts', 'done_parts', 'results', 'issues'))->toBe([
        'title'                => 'All collections',
        'hadith_collection_id' => null,
        'status'               => ImportStatus::COMPLETED,
        'total_parts'          => 2,
        'done_parts'           => ["Ash-Shama'il", 'Muwatta Malik'],
        'results'              => [['name' => "Ash-Shama'il", 'new' => 4, 'updated' => 0]],
        'issues'               => [['reason' => 'The source has no books.', 'unit' => 'collection', 'count' => 1, 'refs' => ['Muwatta Malik']]],
    ]);

    // Again: same books, and the choices of staff stay.
    $books[1]->update(['priority' => 50, 'is_active' => false, 'name' => 'Old', 'hadith_count' => 1]);
    importBooks('sunnah', $this->shamail->id)->assertOk()->assertJson(['new_count' => 0, 'updated_count' => 4]);
    expect(HadithBook::count())->toBe(4)
        ->and($this->shamail->refresh()->book_count)->toBe(4)
        ->and($books[1]->refresh()->only('name', 'priority', 'is_active', 'hadith_count'))->toBe(['name' => 'Eight', 'priority' => 50, 'is_active' => false, 'hadith_count' => 5])
        ->and(ImportLog::latest('id')->first()->only('title', 'hadith_collection_id'))->toBe(['title' => "Ash-Shama'il", 'hadith_collection_id' => $this->shamail->id]);

    $this->get(route('cms.import-logs.index'))->assertOk()->assertSee('2 of 2 collections done')->assertSee('The source has no books');
    $this->get(route('cms.hadith-books.index'))->assertOk()->assertSee('Eight b')->assertSee('15–19');
});

it('imports from hadithapi.com and from the JSON files', function () {
    Http::fake(['hadithapi.test/sahih-bukhari/chapters*' => Http::response(['chapters' => [
        ['id' => 1, 'chapterNumber' => 1, 'chapterEnglish' => 'Revelation', 'chapterUrdu' => 'وحی', 'chapterArabic' => 'كتاب بدء الوحى', 'bookSlug' => 'sahih-bukhari'],
    ]])]);

    importBooks('hadith')->assertOk();
    $book = $this->bukhari->books()->sole();
    expect($book->only('number', 'slug', 'name', 'hadith_start', 'hadith_count'))->toBe(['number' => '1', 'slug' => 'hadith-sahih-bukhari-1', 'name' => 'Revelation', 'hadith_start' => null, 'hadith_count' => null])
        ->and($book->translations->pluck('lang')->all())->toBe(['en', 'ar']);

    // The file has no English names: Arabic is used. A collection without a file is only a note.
    importBooks('other')->assertOk()->assertJson(['new_count' => 24, 'warnings' => ['Collection "Added by hand": The source has no books.']]);
    expect($this->darimi->books()->sum('hadith_count'))->toEqual(3406)
        ->and($this->darimi->books()->where('number', '1')->sole()->name)->toBe(trim(json_decode(file_get_contents(database_path('hadees/sunan-al-darimi.json')), true)['chapters'][0]['arabic']));
});

it('keeps the other collections when one fails, and hides the key', function () {
    HadithCollection::create(['type' => 'hadith', 'slug' => 'broken', 'name' => 'Broken']);
    Http::fake([
        'hadithapi.test/sahih-bukhari/*' => Http::response(['chapters' => [['chapterNumber' => 1, 'chapterEnglish' => 'Revelation']]]),
        'hadithapi.test/broken/*'        => Http::failedConnection('cURL error 28 for https://hadithapi.test/broken/chapters?apiKey=hadith-key'),
    ]);

    $response = importBooks('hadith')->assertStatus(500)->assertJson(['message' => '1 of 2 collection(s) failed. New: 1, Updated: 0']);
    $log      = ImportLog::sole();

    expect($response->getContent() . json_encode($log->getAttributes()))->not->toContain('hadith-key')
        ->and($log->only('status', 'done_parts', 'failed_parts'))->toBe(['status' => ImportStatus::PARTIAL, 'done_parts' => ['Sahih Bukhari'], 'failed_parts' => ['Broken']])
        ->and(HadithBook::count())->toBe(1);

    $this->get(route('cms.import-logs.index'))->assertSee('Import books again')->assertSee('data-import="' . route('cms.hadith-books.import') . '"', false);
});

it('checks the source, the collection and the permission', function () {
    importBooks('wiki')->assertJsonValidationErrors('type');
    importBooks('sunnah', $this->bukhari->id)->assertJsonValidationErrors('collection_id');

    $this->shamail->delete();
    $this->empty->delete();
    expect(importBooks('sunnah')->assertUnprocessable()->json('errors.type.0'))->toContain('Run Import Collections first');

    $staff = User::factory()->create(['role' => 'Quran Staff']);
    $staff->assignRole('Quran Staff');
    $this->actingAs($staff);
    importBooks('hadith')->assertForbidden();
    expect(ImportLog::count())->toBe(0);
});

it('keeps no log of a check that finds nothing', function () {
    $byHand = HadithCollection::where('slug', 'by-hand')->value('id');
    $import = fn(int $id, array $more = []) => $this->postJson(route('cms.hadith-books.import'), ['type' => 'other', 'collection_id' => $id] + $more)->assertOk();

    $import($byHand, ['check' => 1])->assertJson(['new_count' => 0, 'log_id' => null]);
    expect(App\Models\ImportLog::count())->toBe(0);

    $import($byHand);
    $import($this->darimi->id, ['check' => 1])->assertJson(['new_count' => 24]);
    expect(App\Models\ImportLog::count())->toBe(2);
});
