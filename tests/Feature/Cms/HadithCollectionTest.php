<?php

use App\Enums\HadithCollectionType;
use App\Enums\HadithSetupState;
use App\Models\HadithBook;
use App\Models\HadithChapter;
use App\Models\HadithCollection;
use App\Models\HadithCollectionTranslation;
use App\Models\HadithVerse;
use App\Models\ImportLog;
use App\Models\LmsLessonReferenceHadith;
use App\Models\User;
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
        ->and(HadithCollection::where('slug', 'darimi')->sole()->only('is_active', 'auto_hidden'))->toBe(['is_active' => false, 'auto_hidden' => true])
        ->and($bukhari->auto_hidden)->toBeNull();

    $texts = $bukhari->translations->keyBy('lang');
    expect($texts['en']->description)->toBe("About Sahih al-Bukhari.\n\nSecond & last")
        ->and($texts['ar']->name)->toBe('عربي bukhari')
        ->and($texts['ar']->description)->toBeNull() // the API only repeats the English text
        // CollectionTexts knows it as "sahih-bukhari", and fills only what the API does not have.
        ->and($texts['en']->only('name', 'writer'))->toBe(['name' => 'Sahih al-Bukhari', 'writer' => 'Muhammad ibn Ismail al Bukhari (194-256 AH)'])
        ->and($texts['ar']->writer)->toBe('محمد بن إسماعيل البخاري (194-256 هـ)')
        ->and($texts['ml']->name)->toBe('സ്വഹീഹ് അൽ-ബുഖാരി');
});

it('imports from hadithapi.com and from the JSON files', function () {
    actingAsDeveloper();
    fakeHadithApi();

    importCollections('hadith')->assertOk();
    importCollections('other')->assertOk();

    $hadith = HadithCollection::where('type', 'hadith')->orderBy('priority')->get();
    expect($hadith->pluck('is_active', 'slug')->all())->toBe(['sahih-bukhari' => true, 'mishkat' => true, 'musnad-ahmad' => false])
        ->and($hadith[0]->only('writer', 'total_hadith', 'has_books', 'has_chapters'))->toBe(['writer' => 'Imam Bukhari', 'total_hadith' => 7276, 'has_books' => true, 'has_chapters' => false])
        // CollectionTexts knows it as "musnad-ahmad-ibn-hanbal".
        ->and($hadith[2]->translations->pluck('name', 'lang')->get('ml'))->toBe('മുസ്നാദ് അഹ്മദ് ഇബ്ന് ഹന്ബൽ');

    $other = HadithCollection::where('type', 'other')->get()->keyBy('slug');
    expect($other->keys()->sort()->values()->all())->toBe(collect(glob(database_path('hadees/*.json')))->map(fn($f) => basename($f, '.json'))->sort()->values()->all())
        ->and($other['muwatta-malik']->only('name', 'writer', 'available_hadith'))->toBe(['name' => 'Muwatta Malik', 'writer' => 'Imam Malik ibn Anas', 'available_hadith' => 1985])
        ->and($other['muwatta-malik']->translations->pluck('name', 'lang')->all())->toBe(['en' => 'Muwatta Malik', 'ar' => 'موطأ مالك', 'ml' => 'അൽ-മുവത്ത']);

    // Texts the source does not have never replace what staff typed in.
    $ml = $other['muwatta-malik']->translations->firstWhere('lang', 'ml');
    $ml->update(['name' => 'Staff']);
    importCollections('other')->assertOk();
    expect($ml->refresh()->only('name', 'writer'))->toBe(['name' => 'Staff', 'writer' => 'മാലിക് ഇബ്നു അനസ് (93-179 ഹി)']);
});

it('keeps one row per source, and staff choices when importing again', function () {
    actingAsDeveloper();
    fakeSunnah();
    fakeHadithApi();

    importCollections('sunnah')->assertOk();
    importCollections('hadith')->assertOk();
    expect(HadithCollection::where('slug', 'mishkat')->orderBy('id')->pluck('type')->all())->toBe([HadithCollectionType::SUNNAH, HadithCollectionType::HADITH]);

    $mishkat = HadithCollection::where(['type' => 'sunnah', 'slug' => 'mishkat'])->sole();
    $mishkat->update(['name' => 'Old', 'writer' => 'Typed by staff', 'priority' => 99, 'is_active' => false, 'total_hadith' => 1]);
    $mishkat->translations()->where('lang', 'ml')->update(['name' => 'Typed by staff']);
    $mishkat->translations()->where('lang', 'ar')->update(['description' => 'وصف']);

    importCollections('sunnah')->assertOk()->assertJsonPath('message', 'Sunnah import completed. New: 0, Updated: 3');

    expect(HadithCollection::count())->toBe(6)
        ->and($mishkat->refresh()->only('name', 'writer', 'priority', 'is_active', 'total_hadith'))
        ->toBe(['name' => 'Mishkat', 'writer' => 'Typed by staff', 'priority' => 99, 'is_active' => false, 'total_hadith' => 20])
        ->and($mishkat->translations()->pluck('lang')->sort()->values()->all())->toBe(['ar', 'en', 'ml'])
        ->and($mishkat->translations()->where('lang', 'ar')->sole()->description)->toBe('وصف')
        ->and($mishkat->translations()->where('lang', 'ml')->sole()->name)->toBe('Typed by staff');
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
    $collection = HadithCollection::create(['type' => 'other', 'name' => 'Six', 'slug' => 'six', 'total_hadith' => 5678, 'available_hadith' => 1234]);
    $book       = createHadithBook(['name' => 'B1', 'slug' => 'b1', 'hadith_collection_id' => $collection->id]);
    $chapter    = HadithChapter::create(['hadith_book_id' => $book->id, 'chapter_number' => 1, 'slug' => 'c1', 'name' => 'C1']);

    $this->get(route('cms.hadith-collections.index'))->assertOk()
        ->assertSee('0 of 1,234')
        ->assertSee(route('cms.hadith-books.index', ['collection_id' => $collection->id]))
        ->assertDontSee('Import books</a>', false);
    $collection->update(['type' => 'sunnah', 'has_books' => true, 'has_chapters' => true]);
    $this->get(route('cms.hadith-books.index', ['collection_id' => $collection->id]))->assertOk()
        ->assertSee(route('cms.hadith-chapters.index', ['book_id' => $book->id]))
        ->assertSee('Import chapters</a>', false);
    $empty = HadithCollection::create(['type' => 'sunnah', 'name' => 'Empty', 'slug' => 'empty', 'has_books' => true, 'available_hadith' => 10]);
    $this->get(route('cms.hadith-collections.index'))->assertSee(route('cms.hadith-books.index', ['import' => 'sunnah', 'collection_id' => $empty->id]));
    $this->get(route('cms.hadith-chapters.index', ['book_id' => $book->id]))->assertOk()
        ->assertSee(route('cms.hadith-verses.index', ['book_id' => $book->id, 'chapter_id' => $chapter->id]));
});

it('filters the chapters by collection, book, search and status', function () {
    actingAsDeveloper();
    $other   = HadithCollection::create(['type' => 'sunnah', 'name' => 'Second', 'slug' => 'second']);
    $book    = createHadithBook(['name' => 'B1', 'slug' => 'b1']);
    $sibling = createHadithBook(['name' => 'B2', 'slug' => 'b2']);
    $foreign = createHadithBook(['name' => 'B3', 'slug' => 'b3', 'hadith_collection_id' => $other->id]);
    $add     = fn($book, $number, $name, $active = true) => HadithChapter::create([
        'hadith_book_id' => $book->id, 'chapter_number' => $number, 'slug' => "c{$number}", 'name' => $name, 'sort' => (int) $number, 'is_active' => $active,
    ]);
    foreach (range(1, 60) as $number) {
        $add($book, $number, "Chapter {$number} end");
    }
    $add($sibling, '5B', 'Sibling', false);
    $add($foreign, '1', 'Foreign');

    $names = fn(array $query) => $this->getJson(route('cms.hadith-chapters.index', $query))->assertOk()->json('chapters');

    expect($names(['book_id' => $book->id]))->toMatchArray(['total' => 60, 'per_page' => 10])
        ->and($names(['per_page' => 25])['per_page'])->toBe(25)
        ->and($names(['per_page' => 7])['per_page'])->toBe(10)
        ->and($names(['book_id' => $book->id, 'search' => 'chapter 58'])['data'][0]['name'])->toBe('Chapter 58 end')
        ->and($names(['collection_id' => $book->hadith_collection_id])['total'])->toBe(61)
        ->and(array_column($names(['collection_id' => $other->id])['data'], 'name'))->toBe(['Foreign'])
        ->and(array_column($names(['search' => '5B'])['data'], 'name'))->toBe(['Sibling'])
        ->and(array_column($names(['status' => 'inactive'])['data'], 'name'))->toBe(['Sibling']);

    $this->get(route('cms.hadith-chapters.index', ['book_id' => $book->id]))->assertOk()->assertSee('Showing 1 to 10 of 60')->assertSee('page=2');
    $this->getJson(route('cms.hadith-chapters.index', ['collection_id' => $book->hadith_collection_id]))
        ->assertJson(['stats' => ['total_chapters' => 61, 'active_chapters' => 60, 'books' => 2, 'without_english' => 61]]);
    $this->get(route('cms.hadith-chapters.index', ['search' => 'nothing like this']))->assertOk()->assertSee('No chapter matches these filters');
});

it('knows the next step of a collection and of a book', function () {
    $collection = new HadithCollection(['has_books' => true, 'has_chapters' => true, 'available_hadith' => 10]);
    $state      = fn(int $books, int $withChapters, int $withHadiths = 0, bool $booksDone = false, bool $chaptersDone = false, bool $hadithsDone = false) => HadithSetupState::ofCollection(
        $collection->forceFill(['books_count' => $books, 'books_with_chapters_count' => $withChapters, 'books_with_hadiths_count' => $withHadiths]), $booksDone, $chaptersDone, $hadithsDone);
    $ofBook = fn(int $chapters, int $hadiths, bool $chaptersDone = false, bool $hadithsDone = false) => HadithSetupState::ofBook(
        (new HadithBook)->forceFill(['chapter_count' => $chapters, 'verses_count' => $hadiths]), $collection, $chaptersDone, $hadithsDone);

    expect($state(0, 0))->toBe(HadithSetupState::NEEDS_BOOKS)
        ->and($state(0, 0, booksDone: true))->toBe(HadithSetupState::NO_BOOKS)
        ->and($state(3, 1))->toBe(HadithSetupState::NEEDS_CHAPTERS)
        ->and($state(3, 1, chaptersDone: true))->toBe(HadithSetupState::NEEDS_HADITHS)
        ->and($state(3, 3, 1))->toBe(HadithSetupState::NEEDS_HADITHS)
        ->and($state(3, 3, 3))->toBe(HadithSetupState::DONE)
        ->and($state(3, 3, hadithsDone: true))->toBe(HadithSetupState::DONE)
        ->and($ofBook(0, 0))->toBe(HadithSetupState::NEEDS_CHAPTERS)
        ->and($ofBook(0, 0, chaptersDone: true))->toBe(HadithSetupState::NEEDS_HADITHS)
        ->and($ofBook(2, 5))->toBe(HadithSetupState::DONE)
        ->and($ofBook(2, 0, hadithsDone: true))->toBe(HadithSetupState::DONE);

    $collection->available_hadith = 0;
    expect($state(0, 0))->toBe(HadithSetupState::NOT_AVAILABLE);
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

it('deletes a collection with its books and hadiths, unless an import or a lesson needs it', function () {
    actingAsDeveloper();
    [$book, $other] = array_map(function (string $type) {
        $collection = HadithCollection::create(['type' => $type, 'slug' => 'a', 'name' => 'A']);
        $book       = createHadithBook(['hadith_collection_id' => $collection->id, 'name' => 'B', 'slug' => "{$type}-b"]);
        HadithVerse::create(['hadith_book_id' => $book->id, 'hadith_number' => '1', 'text' => 't']);

        return $book;
    }, ['other', 'sunnah']);
    $url = route('cms.hadith-collections.destroy', $book->hadith_collection_id);

    $log = ImportLog::create(['type' => 'verses', 'source' => 'other', 'title' => 'All collections', 'status' => 'running', 'started_at' => now()]);
    $this->deleteJson($url)->assertUnprocessable()->assertSee('waiting or running');
    $log->update(['status' => 'completed']);

    $course    = App\Models\LmsCourse::create(['slug' => 'c', 'type' => 'beginner']);
    $lesson    = $course->chapters()->create(['slug' => 'c'])->lessons()->create(['slug' => 'l']);
    $reference = LmsLessonReferenceHadith::create(['lesson_reference_id' => App\Models\LmsLessonReference::create(['lesson_id' => $lesson->id, 'title' => 'T'])->id, 'hadith_verse_id' => $book->verses()->value('id'), 'verse_no' => 1]);
    $this->deleteJson($url)->assertUnprocessable()->assertSee('1 reference(s)');
    $reference->delete();

    $this->deleteJson($url)->assertOk();
    expect(HadithCollection::pluck('id')->all())->toBe([$other->hadith_collection_id])
        ->and(HadithBook::pluck('id')->all())->toBe([$other->id])
        ->and(HadithVerse::pluck('hadith_book_id')->all())->toBe([$other->id]);

    $admin = User::factory()->create(['role' => 'Hadith Admin']);
    $admin->assignRole('Hadith Admin');
    $this->actingAs($admin)->deleteJson(route('cms.hadith-collections.destroy', $other->hadith_collection_id))->assertForbidden();
    $this->get(route('cms.hadith-collections.index'))->assertOk()->assertDontSee('openDeleteModal(this)', false);
});
