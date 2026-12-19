<?php

use App\Models\HadithBook;
use App\Models\HadithCollection;
use App\Models\HadithCollectionTranslation;
use App\Models\User;

beforeEach(function () {
    $user = User::factory()->create();

    $this->six   = HadithCollection::create(['type' => 'sunnah', 'name' => 'Six', 'slug' => 'six', 'priority' => 1]);
    $this->nine  = HadithCollection::create(['type' => 'hadith', 'name' => 'Nine', 'slug' => 'nine', 'priority' => 2]);
    $this->off   = HadithCollection::create(['type' => 'other', 'name' => 'Off', 'slug' => 'off', 'priority' => 3, 'is_active' => false]);

    foreach (['en', 'ml'] as $lang) {
        HadithCollectionTranslation::create(['hadith_collection_id' => $this->six->id, 'lang' => $lang, 'name' => "Six $lang", 'created_by' => $user->id]);
    }

    HadithBook::create(['name' => 'B1', 'slug' => 'b1', 'group' => 'Kutub al-Sittah', 'hadith_collection_id' => $this->six->id]);
    HadithBook::create(['name' => 'B2', 'slug' => 'b2', 'hadith_collection_id' => $this->six->id, 'is_active' => false]);
    HadithBook::create(['name' => 'B3', 'slug' => 'b3', 'hadith_collection_id' => $this->off->id]);
    HadithBook::create(['name' => 'B4', 'slug' => 'b4']);
});

it('lists active collections in order with their translations', function () {
    $response = $this->getJson('/api/v1/hadith/collections')->assertOk()->assertExactJsonStructure([
        'data'  => ['*' => ['id', 'type', 'slug', 'name', 'writer', 'has_books', 'has_chapters', 'total_hadith', 'available_hadith', 'book_count', 'translations']],
        'links' => ['first', 'last', 'prev', 'next'],
        'meta'  => ['path', 'per_page', 'next_cursor', 'prev_cursor'],
    ]);

    expect($response->json('data.*.slug'))->toBe(['six', 'nine'])
        ->and($response->json('data.0.book_count'))->toBe(1) // active books only
        ->and($response->json('data.0.translations.*.lang'))->toBe(['en', 'ml'])
        ->and(array_keys($response->json('data.0.translations.0')))->toBe(['id', 'hadith_collection_id', 'lang', 'name', 'name_romanized', 'description']);
});

it('filters translations, keeps collections without one and follows the cursor', function () {
    $page = $this->getJson('/api/v1/hadith/collections?translation=ml&per_page=1')->assertOk();
    expect($page->json('data.0.translations.*.name'))->toBe(['Six ml']);

    $next = $this->getJson($page->json('links.next') . '&translation=ml&per_page=1')->assertOk();
    expect($next->json('data.0.slug'))->toBe('nine')->and($next->json('data.0.translations'))->toBe([]);

    $this->getJson('/api/v1/hadith/collections?per_page=0')->assertUnprocessable()->assertJsonValidationErrors('per_page');
});

it('filters collections by type', function () {
    expect($this->getJson('/api/v1/hadith/collections?type=hadith')->assertOk()->json('data.*.slug'))->toBe(['nine']);
    $this->getJson('/api/v1/hadith/collections?type=other')->assertOk()->assertJsonCount(0, 'data'); // inactive
    $this->getJson('/api/v1/hadith/collections?type=wiki')->assertUnprocessable()->assertJsonValidationErrors('type');
});

it('filters books by active collection and keeps the group field', function () {
    $books = $this->getJson('/api/v1/hadith/books?collection=six')->assertOk();
    expect($books->json('data.*.slug'))->toBe(['b1'])
        ->and($books->json('data.0.group'))->toBe('Kutub al-Sittah')
        ->and($books->json('data.0.collection'))->toBe(['id' => $this->six->id, 'type' => 'sunnah', 'slug' => 'six', 'name' => 'Six']);

    $this->getJson('/api/v1/hadith/books?collection=off')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/hadith/books?collection=unknown')->assertOk()->assertJsonCount(0, 'data');
});

it('keeps books of an inactive collection or without one in the full list', function () {
    $books = collect($this->getJson('/api/v1/hadith/books')->assertOk()->json('data'))->keyBy('slug');

    expect($books->keys()->sort()->values()->all())->toBe(['b1', 'b3', 'b4'])
        ->and($books['b3']['collection']['slug'])->toBe('off')
        ->and($books['b4']['collection'])->toBeNull()
        ->and($books['b4']['group'])->toBeNull();

    $this->getJson('/api/v1/hadith/books/b1/chapters')->assertOk()->assertJsonPath('book.collection.slug', 'six');
});
