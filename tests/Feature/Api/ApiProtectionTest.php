<?php

use App\Models\HadithVerse;
use App\Models\QuranChapter;

beforeEach(function () {
    $this->book = createHadithBook(['name' => 'Book', 'slug' => 'book']);

    foreach ([1, 2, 3] as $number) {
        HadithVerse::create([
            'hadith_book_id' => $this->book->id,
            'source_key'     => (string) $number,
            'hadith_number'  => (string) $number,
            'text'           => "Text $number",
            'sort'           => $number,
        ]);
    }
});

it('only answers the website', function () {
    config(['cors.allowed_origins' => ['https://example.com']]);
    $url = '/api/v1/hadith/books';

    $this->getJson($url, ['Origin' => 'https://example.com'])->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', 'https://example.com');
    $this->flushHeaders()->getJson($url, ['Referer' => 'https://example.com/hadith'])->assertOk();

    $this->flushHeaders()->getJson($url)->assertForbidden();
    $this->getJson($url, ['Origin' => 'https://example.com.evil.com'])->assertForbidden();
    $this->getJson($url, ['Origin' => 'http://example.com'])->assertForbidden();
});

it('answers everybody when no website is set', function () {
    $this->getJson('/api/v1/hadith/books')->assertOk();
});

it('limits the calls of a day', function () {
    config(['api.per_day' => 2]);

    $this->getJson('/api/v1/hadith/books')->assertOk();
    $this->getJson('/api/v1/hadith/books')->assertOk();
    $this->getJson('/api/v1/hadith/books')->assertTooManyRequests()->assertHeader('Retry-After');

    $this->travel(25)->hours();
    $this->getJson('/api/v1/hadith/books')->assertOk();
});

it('limits the hadiths of a day, but not the other lists', function () {
    config(['api.texts_per_day' => 4]);

    $this->getJson('/api/v1/hadith/books/book/hadiths')->assertOk()->assertJsonCount(3, 'verses.data');
    $this->getJson('/api/v1/hadith/books/book/hadiths/1')->assertOk();
    $this->getJson('/api/v1/hadith/books/book/hadiths/1')->assertTooManyRequests()->assertHeader('Retry-After');
    $this->getJson('/api/v1/hadith/books')->assertOk();
});

it('never shows hidden records', function () {
    createHadithBook(['name' => 'Hidden', 'slug' => 'hidden', 'is_active' => false]);
    HadithVerse::where('hadith_number', '3')->update(['is_active' => false]);
    QuranChapter::create(['slug' => 'hidden', 'name' => 'Hidden', 'revelation' => 'Meccan', 'no_of_verses' => 1, 'is_active' => false]);

    $this->getJson('/api/v1/hadith/books?active=0')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'book');
    $this->getJson('/api/v1/hadith/books/book/hadiths?active=0')->assertOk()->assertJsonCount(2, 'verses.data');
    $this->getJson('/api/v1/quran/chapters?active=0')->assertOk()->assertJsonCount(0, 'data');
});

it('lets the browser keep an answer, but not an error', function () {
    expect($this->getJson('/api/v1/hadith/books')->headers->get('Cache-Control'))->toBe('max-age=300, private')
        ->and($this->getJson('/api/v1/hadith/books/none/hadiths')->headers->get('Cache-Control'))->not->toContain('max-age=300');
});
