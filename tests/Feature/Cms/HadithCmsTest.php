<?php

use App\Models\HadithBook;
use App\Models\HadithBookTranslation;
use App\Models\HadithChapter;
use App\Models\HadithChapterTranslation;
use App\Models\HadithCollection;
use App\Models\HadithCollectionTranslation;
use App\Models\HadithVerse;
use App\Models\HadithVerseTranslation;

beforeEach(function () {
    $this->admin   = actingAsDeveloper();
    $this->book    = createHadithBook(['name' => 'Bukhari', 'slug' => 'sahih-bukhari']);
    $this->chapter = HadithChapter::create(['hadith_book_id' => $this->book->id, 'chapter_number' => 1, 'slug' => 'revelation', 'name' => 'Revelation']);
    $this->verse   = HadithVerse::create(['hadith_book_id' => $this->book->id, 'hadith_chapter_id' => $this->chapter->id, 'hadith_number' => 1, 'text' => 'old', 'status' => 'Sahih']);
});

it('updates a hadith book, chapter and verse', function () {
    $number = $this->book->number; // fixed after import

    $this->putJson(route('cms.hadith-books.update', $this->book->id), ['name' => 'B2', 'priority' => 7, 'number' => '99'])->assertOk();
    $this->putJson(route('cms.hadith-chapters.update', $this->chapter->id), ['name' => 'C2'])->assertOk();
    $this->putJson(route('cms.hadith-verses.update', $this->verse->id), ['text' => 'new', 'status' => 'Daif'])->assertOk();

    expect($this->book->refresh()->only('name', 'priority', 'number'))->toBe(['name' => 'B2', 'priority' => 7, 'number' => $number])
        ->and($this->chapter->refresh()->name)->toBe('C2')
        ->and($this->verse->refresh()->only('text', 'status'))->toBe(['text' => 'new', 'status' => 'Daif']);
});

it('toggles is_active without touching the hadith grading status', function () {
    $this->patchJson(route('cms.hadith-books.status', $this->book->id))->assertOk();
    $this->patchJson(route('cms.hadith-chapters.status', $this->chapter->id))->assertOk();
    $this->patchJson(route('cms.hadith-verses.status', $this->verse->id))->assertOk();

    expect((bool) $this->book->refresh()->is_active)->toBeFalse()
        ->and($this->verse->refresh()->status)->toBe('Sahih')
        ->and((bool) $this->chapter->refresh()->is_active)->toBeFalse()
        ->and((bool) $this->verse->refresh()->is_active)->toBeFalse();
});

it('stores, updates and toggles a hadith translation', function (string $route, string $model, $payload) {
    $data = $payload($this);
    $key  = array_key_first($data);

    $this->post(route("cms.$route.store"), $data)
        ->assertRedirect(route("cms.$route.index", [$data[$key]]))
        ->assertSessionHas('success');

    $translation = $model::sole();
    expect($translation->lang)->toBe('en')->and($translation->created_by)->toBe($this->admin->id);

    $this->put(route("cms.$route.update", $translation->id), ['id' => $translation->id, 'lang' => 'ml'] + $data)->assertSessionHas('success');
    $this->patchJson(route("cms.$route.status", $translation->id))->assertOk();

    expect($model::sole()->lang)->toBe('ml')->and((bool) $model::sole()->is_active)->toBeFalse();
})->with([
    'collection' => ['hadith-collection-translations', HadithCollectionTranslation::class, fn($t) => ['hadith_collection_id' => HadithCollection::create(['type' => 'other', 'name' => 'C', 'slug' => 'c'])->id, 'lang' => 'en', 'name' => 'N', 'description' => 'D']],
    'book'    => ['hadith-book-translations', HadithBookTranslation::class, fn($t) => ['hadith_book_id' => $t->book->id, 'lang' => 'en', 'name' => 'N']],
    'chapter' => ['hadith-chapter-translations', HadithChapterTranslation::class, fn($t) => ['hadith_chapter_id' => $t->chapter->id, 'lang' => 'en', 'name' => 'N']],
    'verse'   => ['hadith-verse-translations', HadithVerseTranslation::class, fn($t) => ['hadith_verse_id' => $t->verse->id, 'lang' => 'en', 'text' => 'T']],
]);

it('resets book and chapter counts from real rows', function () {
    $this->postJson(route('cms.hadith-books.reset-counts'))->assertOk()->assertJson(['status' => true]);
    $this->postJson(route('cms.hadith-chapters.reset-counts'), ['book_id' => $this->book->id])->assertOk()->assertJson(['status' => true]);

    expect($this->book->refresh()->chapter_count)->toBe(1)
        ->and($this->book->only('hadith_count', 'imported_hadith_count'))->toBe(['hadith_count' => null, 'imported_hadith_count' => 1])
        ->and($this->book->collection->only('book_count', 'chapter_count', 'imported_hadith_count'))->toBe(['book_count' => 1, 'chapter_count' => 1, 'imported_hadith_count' => 1])
        ->and($this->chapter->refresh()->hadith_count)->toBe(1);
});

it('shows hidden rows that have hadiths when the counts are reset, but not what staff has hidden', function () {
    $this->book->collection->update(['is_active' => false, 'auto_hidden' => true]);
    $this->book->update(['is_active' => false, 'auto_hidden' => true]);
    $this->chapter->update(['is_active' => false, 'auto_hidden' => false]);
    $empty = $this->book->replicate()->fill(['slug' => 'empty', 'number' => 'empty', 'is_active' => false, 'auto_hidden' => true]);
    $empty->save();

    $this->postJson(route('cms.hadith-books.reset-counts'))->assertOk()->assertSee('2 hidden item(s) with hadiths are visible again');

    expect($this->book->refresh()->is_active)->toBeTrue()
        ->and($this->book->auto_hidden)->toBeNull()
        ->and($this->book->collection->refresh()->is_active)->toBeTrue()
        ->and($this->chapter->refresh()->is_active)->toBeFalse()
        ->and($empty->refresh()->is_active)->toBeFalse();
});
