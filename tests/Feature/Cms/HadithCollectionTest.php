<?php

use App\Models\HadithBook;
use App\Models\HadithChapter;
use App\Models\HadithCollection;
use App\Models\HadithCollectionTranslation;
use App\Models\User;
use App\Services\HadithBookImportService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Http;

it('creates, updates and toggles a collection', function () {
    actingAsDeveloper();

    $this->postJson(route('cms.hadith-collections.store'), ['name' => 'First', 'slug' => 'The First'])->assertOk();
    $this->postJson(route('cms.hadith-collections.store'), ['name' => 'Second', 'slug' => 'second'])->assertOk();

    $first = HadithCollection::where('slug', 'the-first')->sole();
    expect($first->priority)->toBe(1)
        ->and(HadithCollection::where('slug', 'second')->sole()->priority)->toBe(2);

    $this->putJson(route('cms.hadith-collections.update', $first->id), ['name' => 'Renamed', 'slug' => 'changed', 'priority' => 5])->assertOk();
    $this->patchJson(route('cms.hadith-collections.status', $first->id))->assertOk();

    // The slug is fixed after creation.
    expect($first->refresh()->only('name', 'slug', 'priority', 'is_active'))
        ->toBe(['name' => 'Renamed', 'slug' => 'the-first', 'priority' => 5, 'is_active' => false]);
});

it('rejects a duplicate collection name or slug but accepts an unchanged record', function () {
    actingAsDeveloper();
    $a = HadithCollection::create(['name' => 'A', 'slug' => 'a']);
    $b = HadithCollection::create(['name' => 'B', 'slug' => 'b']);

    $this->postJson(route('cms.hadith-collections.store'), ['name' => 'A', 'slug' => 'A'])->assertJsonValidationErrors(['name', 'slug']);
    $this->postJson(route('cms.hadith-collections.store'), ['name' => 'C', 'slug' => '***'])->assertJsonValidationErrors('slug');
    $this->putJson(route('cms.hadith-collections.update', $b->id), ['name' => 'A'])->assertJsonValidationErrors('name');
    $this->putJson(route('cms.hadith-collections.update', $a->id), ['name' => 'A'])->assertOk();
});

it('shows the books, chapters and hadiths of each collection', function () {
    actingAsDeveloper();
    $collection = HadithCollection::create(['name' => 'Six', 'slug' => 'six']);
    $book       = HadithBook::create(['name' => 'B1', 'slug' => 'b1', 'hadith_collection_id' => $collection->id, 'chapter_count' => 10, 'hadith_count' => 1200]);
    HadithBook::create(['name' => 'B2', 'slug' => 'b2', 'hadith_collection_id' => $collection->id, 'chapter_count' => 5, 'hadith_count' => 34]);
    $chapter = HadithChapter::create(['hadith_book_id' => $book->id, 'chapter_number' => 1, 'slug' => 'c1', 'name' => 'C1']);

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
    $collection = HadithCollection::create(['name' => 'Six', 'slug' => 'six']);
    $book       = HadithBook::create(['name' => 'B', 'slug' => 'b']);
    $url        = route('cms.hadith-books.update', $book->id);

    $this->putJson($url, ['name' => 'B', 'hadith_collection_id' => $collection->id])->assertOk();
    expect($book->refresh()->collection->name)->toBe('Six');

    $this->putJson($url, ['name' => 'B', 'hadith_collection_id' => 999])->assertJsonValidationErrors('hadith_collection_id');
    $this->putJson($url, ['name' => 'B', 'hadith_collection_id' => ''])->assertOk();
    expect($book->refresh()->hadith_collection_id)->toBeNull();
});

it('starts without collections, imports twice without duplicates and never moves a book', function () {
    actingAsDeveloper();
    expect(HadithCollection::count())->toBe(0);

    $bukhari = HadithBook::create(['name' => 'Bukhari', 'slug' => 'sahih-bukhari']);
    $mine    = HadithCollection::create(['name' => 'Mine', 'slug' => 'mine']);
    $mishkat = HadithBook::create(['name' => 'Mishkat', 'slug' => 'mishkat', 'hadith_collection_id' => $mine->id]);

    $this->postJson(route('cms.hadith-collections.import'))->assertOk()->assertJson(['status' => true, 'warnings' => []]);
    $this->postJson(route('cms.hadith-collections.import'))->assertOk();

    expect(HadithCollection::count())->toBe(4)
        ->and(HadithCollectionTranslation::count())->toBe(9)
        ->and($bukhari->refresh()->collection->slug)->toBe('kutub-al-sittah')
        ->and($mishkat->refresh()->hadith_collection_id)->toBe($mine->id);
});

it('keeps priority and status on a second import and skips a name that is taken', function () {
    actingAsDeveloper();
    HadithCollection::create(['name' => 'Kutub al-Sittah', 'slug' => 'kutub-al-sittah', 'priority' => 9, 'is_active' => false]);
    HadithCollection::create(['name' => 'Thematic', 'slug' => 'my-themes']);

    $response = $this->postJson(route('cms.hadith-collections.import'))->assertOk();

    expect($response->json('warnings'))->toHaveCount(1)
        ->and(HadithCollection::where('slug', 'thematic')->exists())->toBeFalse()
        ->and(HadithCollection::where('slug', 'kutub-al-sittah')->sole()->only('priority', 'is_active'))->toBe(['priority' => 9, 'is_active' => false]);
});

it('links imported books to their collection, or warns when collections are missing', function () {
    actingAsDeveloper();
    config(['services.hadith.api_key' => 'k', 'services.hadith.books' => 'https://example.test/{api_key}']);
    Http::fake(['*' => Http::response(['books' => [
        ['id' => 1, 'bookName' => 'Sahih Bukhari', 'bookSlug' => 'sahih-bukhari', 'hadiths_count' => '10', 'chapters_count' => '2'],
    ]])]);

    $first = app(HadithBookImportService::class)->importBooks();
    expect($first['status'])->toBeTrue()
        ->and(implode($first['warnings']))->toContain('Run Import Collections')
        ->and(HadithBook::sole()->hadith_collection_id)->toBeNull();

    $this->postJson(route('cms.hadith-collections.import'))->assertOk();
    $other = HadithCollection::create(['name' => 'Other', 'slug' => 'other']);
    HadithBook::sole()->update(['hadith_collection_id' => null]);

    expect(app(HadithBookImportService::class)->importBooks()['warnings'])->toBe([])
        ->and(HadithBook::sole()->collection->slug)->toBe('kutub-al-sittah');

    HadithBook::sole()->update(['hadith_collection_id' => $other->id]);
    app(HadithBookImportService::class)->importBooks();
    expect(HadithBook::sole()->hadith_collection_id)->toBe($other->id);
});

it('requires a permission for every collection action', function () {
    $this->seed(RolePermissionSeeder::class);
    $user = User::factory()->create(['role' => 'Quran Staff']);
    $user->assignRole('Quran Staff');
    $this->actingAs($user);

    $collection  = HadithCollection::create(['name' => 'A', 'slug' => 'a']);
    $translation = HadithCollectionTranslation::create(['hadith_collection_id' => $collection->id, 'lang' => 'en', 'name' => 'A', 'created_by' => $user->id]);

    $this->getJson(route('cms.hadith-collections.index'))->assertForbidden();
    $this->postJson(route('cms.hadith-collections.store'), ['name' => 'B', 'slug' => 'b'])->assertForbidden();
    $this->postJson(route('cms.hadith-collections.import'))->assertForbidden();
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
    $this->postJson(route('cms.hadith-collections.import'))->assertOk();
});
