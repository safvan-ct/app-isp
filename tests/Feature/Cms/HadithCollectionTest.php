<?php

use App\Enums\HadithCollectionType;
use App\Models\HadithBook;
use App\Models\HadithChapter;
use App\Models\HadithCollection;
use App\Models\HadithCollectionTranslation;
use App\Models\User;
use App\Services\HadithBookImportService;
use App\Services\HadithCollectionImportService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    config([
        'services.hadith.api_key' => 'hadith-key',
        'services.hadith.books'   => 'https://hadithapi.test/books?apiKey={api_key}',
        'services.sunnah.api_key' => 'sunnah-key',
        'services.sunnah.url'     => 'https://sunnah.test/v1',
    ]);
});

/** One item of https://api.sunnah.com/v1/collections */
function sunnahItem(string $name, string $title, int $available = 10): array
{
    $intro = "About <i>{$title}</i>.\r\n<br>\r\n<a href=\"/x\">Second &amp; last</a>";

    return [
        'name' => $name, 'hasBooks' => 'yes', 'hasChapters' => 'no',
        'collection' => [
            ['lang' => 'en', 'title' => $title, 'shortIntro' => $intro],
            ['lang' => 'ar', 'title' => " عربي {$name} ", 'shortIntro' => $intro],
        ],
        'totalHadith' => 20, 'totalAvailableHadith' => $available,
    ];
}

function fakeSunnah(): void
{
    Http::fake([
        'sunnah.test/v1/collections?limit=50&page=1' => Http::response(['data' => [sunnahItem('bukhari', 'Sahih al-Bukhari'), sunnahItem('mishkat', 'Mishkat')], 'total' => 3, 'next' => 2]),
        'sunnah.test/v1/collections?limit=50&page=2' => Http::response(['data' => [sunnahItem('darimi', 'Sunan ad-Darimi', 0)], 'total' => 3, 'next' => null]),
    ]);
}

function fakeHadithApi(): void
{
    Http::fake(['hadithapi.test/*' => Http::response(['status' => 200, 'books' => [
        ['id' => 1, 'bookName' => 'Sahih Bukhari', 'writerName' => 'Imam Bukhari', 'bookSlug' => 'sahih-bukhari', 'hadiths_count' => 7276, 'chapters_count' => 99],
        ['id' => 8, 'bookName' => 'Mishkat Al-Masabih', 'writerName' => 'Imam Khatib', 'bookSlug' => 'mishkat', 'hadiths_count' => 6293, 'chapters_count' => 29],
        ['id' => 9, 'bookName' => 'Musnad Ahmad', 'writerName' => 'Imam Ahmad', 'bookSlug' => 'musnad-ahmad', 'hadiths_count' => 0, 'chapters_count' => 14],
    ]])]);
}

function importCollections(string $type)
{
    return test()->postJson(route('cms.hadith-collections.import'), ['type' => $type]);
}

it('imports every page from sunnah.com', function () {
    actingAsDeveloper();
    fakeSunnah();

    importCollections('sunnah')->assertOk()->assertJson(['status' => true, 'warnings' => []]);

    Http::assertSentCount(2);
    Http::assertSent(fn($request) => $request->hasHeader('X-API-Key', 'sunnah-key'));

    $bukhari = HadithCollection::where('slug', 'bukhari')->sole();
    expect(HadithCollection::orderBy('priority')->pluck('slug')->all())->toBe(['bukhari', 'mishkat', 'darimi'])
        ->and($bukhari->only('type', 'name', 'has_books', 'has_chapters', 'total_hadith', 'available_hadith', 'is_active'))->toBe([
            'type' => HadithCollectionType::SUNNAH, 'name' => 'Sahih al-Bukhari', 'has_books' => true, 'has_chapters' => false,
            'total_hadith' => 20, 'available_hadith' => 10, 'is_active' => true,
        ])
        // Nothing to read yet: starts switched off.
        ->and(HadithCollection::where('slug', 'darimi')->sole()->is_active)->toBeFalse();

    $texts = $bukhari->translations->keyBy('lang');
    expect($texts['en']->description)->toBe("About Sahih al-Bukhari.\n\nSecond & last")
        ->and($texts['ar']->name)->toBe('عربي bukhari')
        ->and($texts['ar']->description)->toBeNull(); // the API only repeats the English text
});

it('imports from hadithapi.com and from the JSON files', function () {
    actingAsDeveloper();
    fakeHadithApi();

    importCollections('hadith')->assertOk();
    importCollections('other')->assertOk();

    $hadith = HadithCollection::where('type', 'hadith')->orderBy('priority')->get();
    expect($hadith->pluck('is_active', 'slug')->all())->toBe(['sahih-bukhari' => true, 'mishkat' => true, 'musnad-ahmad' => false])
        ->and($hadith[0]->only('writer', 'total_hadith', 'has_books', 'has_chapters'))->toBe(['writer' => 'Imam Bukhari', 'total_hadith' => 7276, 'has_books' => false, 'has_chapters' => true]);

    $other = HadithCollection::where('type', 'other')->get()->keyBy('slug');
    expect($other->keys()->sort()->values()->all())->toBe(collect(glob(database_path('hadees/*.json')))->map(fn($f) => basename($f, '.json'))->sort()->values()->all())
        ->and($other['muwatta-malik']->only('name', 'writer', 'available_hadith'))->toBe(['name' => 'Muwatta Malik', 'writer' => 'Imam Malik ibn Anas', 'available_hadith' => 1985])
        ->and($other['muwatta-malik']->translations->pluck('name', 'lang')->all())->toBe(['en' => 'Muwatta Malik', 'ar' => 'موطأ مالك']);
});

it('keeps one row per source, and staff choices when importing again', function () {
    $user = actingAsDeveloper();
    fakeSunnah();
    fakeHadithApi();

    importCollections('sunnah')->assertOk();
    importCollections('hadith')->assertOk();
    expect(HadithCollection::where('slug', 'mishkat')->orderBy('id')->pluck('type')->all())->toBe([HadithCollectionType::SUNNAH, HadithCollectionType::HADITH]);

    $mishkat = HadithCollection::where(['type' => 'sunnah', 'slug' => 'mishkat'])->sole();
    $mishkat->update(['name' => 'Old', 'writer' => 'Typed by staff', 'priority' => 99, 'is_active' => false, 'total_hadith' => 1]);
    HadithCollectionTranslation::create(['hadith_collection_id' => $mishkat->id, 'lang' => 'ml', 'name' => 'മിഷ്കാത്ത്', 'created_by' => $user->id]);
    $mishkat->translations()->where('lang', 'ar')->update(['description' => 'وصف']);

    importCollections('sunnah')->assertOk()->assertJsonPath('message', 'Sunnah import completed. New: 0, Updated: 3, Books linked: 0');

    expect(HadithCollection::count())->toBe(6)
        ->and($mishkat->refresh()->only('name', 'writer', 'priority', 'is_active', 'total_hadith'))
        ->toBe(['name' => 'Mishkat', 'writer' => 'Typed by staff', 'priority' => 99, 'is_active' => false, 'total_hadith' => 20])
        ->and($mishkat->translations()->pluck('lang')->sort()->values()->all())->toBe(['ar', 'en', 'ml'])
        ->and($mishkat->translations()->where('lang', 'ar')->sole()->description)->toBe('وصف');
});

it('changes nothing and hides the key when a source fails', function () {
    actingAsDeveloper();
    Http::fake([
        'sunnah.test/v1/collections?limit=50&page=1' => Http::response(['data' => [sunnahItem('bukhari', 'B')], 'next' => 2]),
        'sunnah.test/v1/collections?limit=50&page=2' => Http::response(['message' => 'Forbidden'], 403),
        'hadithapi.test/*'                           => Http::failedConnection('cURL error 28 for https://hadithapi.test/books?apiKey=hadith-key'),
    ]);

    importCollections('sunnah')->assertStatus(500)->assertJson(['status' => false, 'message' => 'Import failed: sunnah.com did not answer correctly (status 403).']);
    expect(importCollections('hadith')->assertStatus(500)->getContent())->not->toContain('hadith-key');

    config(['services.sunnah.api_key' => null]);
    importCollections('sunnah')->assertStatus(500)->assertJsonPath('message', 'Import failed: SUNNAH_API_KEY is missing in the .env file.');

    expect(HadithCollection::count())->toBe(0);
});

it('reports an answer in an unexpected format', function () {
    actingAsDeveloper();
    Http::fake(['hadithapi.test/*' => Http::sequence()->push(['books' => []])->push(['books' => [['id' => 1]]])]);

    importCollections('hadith')->assertStatus(500)->assertJsonPath('message', 'Import failed: The source returned no collections.');
    importCollections('hadith')->assertStatus(500)->assertJsonPath('message', 'Import failed: the source sent data in an unexpected format.');
});

it('needs a valid type to import', function () {
    actingAsDeveloper();

    $this->postJson(route('cms.hadith-collections.import'))->assertJsonValidationErrors('type');
    importCollections('wikipedia')->assertJsonValidationErrors('type');
});

it('links books to the collection of the same source', function () {
    actingAsDeveloper();
    fakeSunnah();
    fakeHadithApi();
    $books = app(HadithBookImportService::class);

    // No collections yet, and the sunnah.com ones do not count.
    importCollections('sunnah')->assertOk();
    $first = $books->importBooks();
    expect(implode($first['warnings']))->toContain("choose 'Hadith'")
        ->and(HadithBook::whereNotNull('hadith_collection_id')->count())->toBe(0)
        ->and(HadithBook::where('slug', 'sahih-bukhari')->sole()->group)->toBe('Kutub al-Sittah');

    // Importing collections later links the waiting books.
    importCollections('hadith')->assertJsonPath('message', 'Hadith import completed. New: 3, Updated: 0, Books linked: 2');
    $mishkat = HadithBook::where('slug', 'mishkat')->sole();
    expect($mishkat->collection->type)->toBe(HadithCollectionType::HADITH);

    // A book moved by staff stays where it is.
    $mine = HadithCollection::create(['type' => 'other', 'name' => 'Mine', 'slug' => 'mine']);
    $mishkat->update(['hadith_collection_id' => $mine->id]);
    importCollections('hadith')->assertOk();
    $books->importBooks();
    expect($mishkat->refresh()->hadith_collection_id)->toBe($mine->id);

    // A JSON book links to type Other.
    importCollections('other')->assertOk();
    $malik = HadithBook::create(['name' => 'Malik', 'slug' => 'muwatta-malik']);
    expect(app(HadithCollectionImportService::class)->linkBook($malik, HadithCollectionType::OTHER))->toBeNull()
        ->and($malik->collection->slug)->toBe('muwatta-malik');
});

it('creates, updates and toggles a collection of type Other', function () {
    actingAsDeveloper();

    $this->postJson(route('cms.hadith-collections.store'), ['name' => 'First', 'slug' => 'The First', 'writer' => 'W', 'type' => 'sunnah'])->assertOk();
    $this->postJson(route('cms.hadith-collections.store'), ['name' => 'Second', 'slug' => 'second'])->assertOk();

    $first = HadithCollection::where('slug', 'the-first')->sole();
    expect($first->only('type', 'priority', 'writer'))->toBe(['type' => HadithCollectionType::OTHER, 'priority' => 1, 'writer' => 'W'])
        ->and(HadithCollection::where('slug', 'second')->sole()->priority)->toBe(2);

    $this->putJson(route('cms.hadith-collections.update', $first->id), ['name' => 'Renamed', 'slug' => 'changed', 'type' => 'hadith', 'priority' => 5])->assertOk();
    $this->patchJson(route('cms.hadith-collections.status', $first->id))->assertOk();

    // Type and slug are fixed after creation.
    expect($first->refresh()->only('type', 'name', 'slug', 'priority', 'is_active'))
        ->toBe(['type' => HadithCollectionType::OTHER, 'name' => 'Renamed', 'slug' => 'the-first', 'priority' => 5, 'is_active' => false]);
});

it('rejects a slug used in type Other, but not one of another source', function () {
    actingAsDeveloper();
    HadithCollection::create(['type' => 'other', 'name' => 'A', 'slug' => 'a']);
    HadithCollection::create(['type' => 'sunnah', 'name' => 'B', 'slug' => 'b']);
    $url = route('cms.hadith-collections.store');

    $this->postJson($url, ['name' => 'A', 'slug' => 'A'])->assertJsonValidationErrors('slug');
    $this->postJson($url, ['name' => 'C', 'slug' => '***'])->assertJsonValidationErrors('slug');
    $this->postJson($url, ['name' => 'B', 'slug' => 'b'])->assertOk();
});

it('links each level of the screens to the next', function () {
    actingAsDeveloper();
    $collection = HadithCollection::create(['type' => 'other', 'name' => 'Six', 'slug' => 'six', 'total_hadith' => 1234]);
    $book       = HadithBook::create(['name' => 'B1', 'slug' => 'b1', 'hadith_collection_id' => $collection->id]);
    $chapter    = HadithChapter::create(['hadith_book_id' => $book->id, 'chapter_number' => 1, 'slug' => 'c1', 'name' => 'C1']);

    $this->get(route('cms.hadith-collections.index'))->assertOk()
        ->assertSee('1,234')
        ->assertSee(route('cms.hadith-books.index', ['collection_id' => $collection->id]));
    $this->get(route('cms.hadith-books.index', ['collection_id' => $collection->id]))->assertOk()
        ->assertSee(route('cms.hadith-chapters.index', ['book_id' => $book->id]));
    $this->get(route('cms.hadith-chapters.index', ['book_id' => $book->id]))->assertOk()
        ->assertSee(route('cms.hadith-verses.index', ['book_id' => $book->id, 'chapter_id' => $chapter->id]));
});

it('sets and clears the collection of a book', function () {
    actingAsDeveloper();
    $collection = HadithCollection::create(['type' => 'other', 'name' => 'Six', 'slug' => 'six']);
    $book       = HadithBook::create(['name' => 'B', 'slug' => 'b']);
    $url        = route('cms.hadith-books.update', $book->id);

    $this->putJson($url, ['name' => 'B', 'group' => 'G', 'hadith_collection_id' => $collection->id])->assertOk();
    expect($book->refresh()->collection->name)->toBe('Six')->and($book->group)->toBe('G');

    $this->putJson($url, ['name' => 'B', 'hadith_collection_id' => 999])->assertJsonValidationErrors('hadith_collection_id');
    $this->putJson($url, ['name' => 'B', 'hadith_collection_id' => ''])->assertOk();
    expect($book->refresh()->hadith_collection_id)->toBeNull();
});

it('requires a permission for every collection action', function () {
    $this->seed(RolePermissionSeeder::class);
    $user = User::factory()->create(['role' => 'Quran Staff']);
    $user->assignRole('Quran Staff');
    $this->actingAs($user);

    $collection  = HadithCollection::create(['type' => 'other', 'name' => 'A', 'slug' => 'a']);
    $translation = HadithCollectionTranslation::create(['hadith_collection_id' => $collection->id, 'lang' => 'en', 'name' => 'A', 'created_by' => $user->id]);

    $this->getJson(route('cms.hadith-collections.index'))->assertForbidden();
    $this->postJson(route('cms.hadith-collections.store'), ['name' => 'B', 'slug' => 'b'])->assertForbidden();
    importCollections('sunnah')->assertForbidden();
    $this->putJson(route('cms.hadith-collections.update', $collection->id), ['name' => 'B'])->assertForbidden();
    $this->patchJson(route('cms.hadith-collections.status', $collection->id))->assertForbidden();
    $this->getJson(route('cms.hadith-collection-translations.index', $collection->id))->assertForbidden();
    $this->patchJson(route('cms.hadith-collection-translations.status', $translation->id))->assertForbidden();
});

it('lets Hadith Admin manage collections', function () {
    $this->seed(RolePermissionSeeder::class);
    $user = User::factory()->create(['role' => 'Hadith Admin']);
    $user->assignRole('Hadith Admin');
    $this->actingAs($user);

    $this->get(route('cms.hadith-collections.index'))->assertOk()->assertSee('Import Collections');
    importCollections('other')->assertOk();
});
