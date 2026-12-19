<?php

use App\Models\HadithBook;
use App\Models\HadithChapter;
use App\Models\HadithVerse;
use App\Models\QuranChapter;
use App\Models\QuranVerse;

it('renders the static public pages', function (string $url) {
    $this->get($url)->assertOk();
})->with(['/', '/contact', '/register', '/quran', '/hadith']);

it('switches language', function () {
    $this->get(route('change.language', 'en'))->assertRedirect()->assertSessionHas('lang', 'en');
});

it('renders quran pages and references', function () {
    $chapter = QuranChapter::create(['slug' => 'al-fatihah', 'name' => 'Al-Fatihah', 'revelation' => 'Meccan', 'no_of_verses' => 7]);
    foreach ([1, 2, 3] as $number) {
        QuranVerse::create(['quran_chapter_id' => $chapter->id, 'number_in_chapter' => $number, 'text' => "ayah-{$number}", 'juz' => 1, 'manzil' => 1]);
    }

    $this->get("/quran/{$chapter->id}")->assertOk()->assertSee('ayah-1');
    $this->get('/quran/999')->assertNotFound();
    $this->getJson("/fetch/quran-ayahs?chapter_id={$chapter->id}")->assertOk()->assertJsonCount(3);

    $html = $this->getJson("/fetch/quran-reference/{$chapter->id}/2-3")->assertOk()->json('html');
    expect($html)->toContain('ayah-2', 'ayah-3')->not->toContain('ayah-1');
});

it('renders hadith pages and references', function () {
    $book    = createHadithBook(['name' => 'Bukhari', 'slug' => 'sahih-bukhari']);
    $chapter = HadithChapter::create(['hadith_book_id' => $book->id, 'chapter_number' => 1, 'slug' => 'revelation', 'name' => 'Revelation']);
    HadithVerse::create(['hadith_book_id' => $book->id, 'hadith_chapter_id' => $chapter->id, 'hadith_number' => 5, 'text' => 'hadith-five']);

    $this->get("/hadith/{$book->id}/chapters")->assertOk()->assertSee('Revelation');
    $this->get("/hadith/{$book->id}/chapter/{$chapter->id}")->assertOk()->assertSee('hadith-five');
    $this->get("/hadith/{$book->id}/verse/5")->assertOk()->assertSee('hadith-five');
    $this->get("/hadith/{$book->id}/verse/999")->assertNotFound();

    $this->getJson("/fetch/hadith-chapters?hadith_book_id={$book->id}")->assertOk()->assertJsonCount(1);
    $this->getJson("/fetch/hadith-verses?hadith_chapter_id={$chapter->id}&search=5")->assertOk()->assertJsonCount(1);
    expect($this->getJson('/fetch/hadith-reference/sahih-bukhari/5')->assertOk()->json('html'))->toContain('hadith-five');
});

it('shows the hadiths of a book without chapters, and numbers with a letter', function () {
    $book = createHadithBook(['name' => 'Faith', 'slug' => 'muslim-1']);
    HadithVerse::create(['hadith_book_id' => $book->id, 'hadith_number' => '8 a', 'text' => 'eight-a', 'status' => 'Muttafaqun', 'sort' => 1]);
    HadithVerse::create(['hadith_book_id' => $book->id, 'hadith_number' => '8 b', 'text' => 'eight-b', 'sort' => 2]);
    HadithVerse::create(['hadith_book_id' => $book->id, 'hadith_number' => '9', 'text' => 'nine', 'status' => 'Sahih', 'sort' => 3]);

    $this->get("/hadith/{$book->id}/chapters")->assertOk()->assertSeeInOrder(['eight-a', 'Muttafaqun', 'eight-b', 'nine'])->assertDontSee('app.muttafaqun');
    $this->get("/hadith/{$book->id}/verse/8")->assertOk()->assertSee('eight-a')->assertSee('eight-b')->assertDontSee('nine');
    $this->get("/hadith/{$book->id}/verse/8%20b")->assertOk()->assertSee('eight-b')->assertDontSee('eight-a');
    expect($this->getJson('/fetch/hadith-reference/muslim-1/8%20a')->assertOk()->json('html'))->toContain('eight-a');
});

it('forwards old admin links to the cms', function (string $old, string $new) {
    $this->get($old)->assertRedirect($new);
})->with([
    ['/admin', '/cms/dashboard'],
    ['/admin/login', '/cms/login'],
    ['/admin/hadith-verses?book_id=1&chapter_id=2', '/cms/hadith-verses?book_id=1&chapter_id=2'],
]);
