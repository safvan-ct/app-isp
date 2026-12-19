<?php

use App\Enums\ImportStatus;
use App\Models\ImportLog;
use App\Models\QuranChapter;
use App\Models\QuranChapterTranslation;
use App\Models\QuranVerse;
use App\Models\QuranVerseTranslation;
use App\Models\User;
use Illuminate\Support\Facades\Http;

const BISMILLAH = 'بِسْمِ ٱللَّهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ';

/** Chapter 95 writes it with other vowel signs. */
const BISMILLAH_95 = 'بِّسْمِ ٱللَّهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ';

/** The answer for one chapter of two verses, in every language. */
function quranAnswer(int $chapter, string $first, array $change = []): array
{
    $texts = $change + [
        'quran-uthmani'  => [$first, "ar {$chapter}:2"],
        'en.asad'        => ["en {$chapter}:1", "en {$chapter}:2"],
        'ml.abdulhameed' => ["ml {$chapter}:1", "ml {$chapter}:2"],
        'hi.hindi'       => ["hi {$chapter}:1", "hi {$chapter}:2"],
    ];

    return ['data' => collect($texts)->map(fn(array $verses, string $edition) => [
        'edition' => ['identifier' => $edition],
        'ayahs'   => collect($verses)->map(fn(string $text, int $index) => [
            'number' => $chapter * 10 + $index, 'numberInSurah' => $index + 1, 'text' => $text,
            'juz'    => 1, 'manzil' => 1, 'ruku' => 1, 'hizbQuarter' => 1,
            'sajda'  => $index ? ['id' => 1, 'recommended' => false, 'obligatory' => true] : false,
        ])->all(),
    ])->values()->all()];
}

beforeEach(function () {
    $this->admin = actingAsDeveloper();
    Http::preventStrayRequests();

    $chapters = collect([1 => 'Al-Faatiha', 2 => 'Al-Baqara', 9 => 'At-Tawba', 95 => 'At-Tin'])
        ->map(fn(string $name, int $number) => [
            'number'                 => $number, 'name'          => "سُورَةُ ar{$number}", 'englishName' => $name,
            'englishNameTranslation' => "Meaning {$number}", 'numberOfAyahs' => 2, 'revelationType' => 'Meccan',
        ])->values()->all();

    $this->answers = [
        1  => Http::response(quranAnswer(1, "\u{FEFF}" . BISMILLAH)),
        2  => Http::response(quranAnswer(2, BISMILLAH . ' الٓمٓ')),
        9  => Http::response(quranAnswer(9, 'بَرَآءَةٌ مِّنَ ٱللَّهِ')),
        95 => Http::response(quranAnswer(95, BISMILLAH_95 . ' وَٱلتِّينِ')),
    ];

    // Looks the answer up at the time of the request, so a test can replace it.
    Http::fake(function ($request) use ($chapters) {
        return preg_match('#/surah/(\d+)/editions/#', $request->url(), $match)
            ? $this->answers[$match[1]]
            : Http::response(['data' => $chapters]);
    });

    $this->importChapters = fn() => $this->postJson(route('cms.quran-chapters.import'));
    $this->importVerses   = fn(?int $chapter = null, array $more = []) => $this->postJson(route('cms.quran-verses.import'), ['chapter_id' => $chapter] + $more);
});

it('imports the chapters, and again without touching switches and Malayalam names', function () {
    ($this->importChapters)()->assertOk()->assertJson(['status' => true, 'new_count' => 4, 'updated_count' => 0]);

    $chapter = QuranChapter::find(95);
    expect($chapter->only('slug', 'name', 'revelation', 'no_of_verses'))
        ->toBe(['slug' => 'at-tin', 'name' => 'ar95', 'revelation' => 'Meccan', 'no_of_verses' => 2])
        ->and($chapter->translations->pluck('name_tr', 'lang')->all())->toBe(['en' => 'Meaning 95', 'ml' => null]);

    $chapter->update(['name' => 'Edited', 'is_active' => false]);
    QuranChapterTranslation::where(['quran_chapter_id' => 95, 'lang' => 'ml'])->update(['name' => 'Edited']);
    ($this->importChapters)()->assertOk()->assertJson(['new_count' => 0, 'updated_count' => 4]);

    expect($chapter->refresh()->name)->toBe('ar95')
        ->and($chapter->is_active)->toBeFalse()
        ->and(QuranChapterTranslation::where(['quran_chapter_id' => 95, 'lang' => 'ml'])->value('name'))->toBe('Edited')
        ->and(QuranChapterTranslation::count())->toBe(8);

    $this->get(route('cms.import-logs.index', ['type' => 'quran_chapters']))->assertOk()->assertSee('Next: import verses');
});

it('imports the verses of every chapter in four languages', function (int $stepSeconds) {
    // With 0 seconds there is one group of five chapters per step.
    config(['queue.import_step_seconds' => $stepSeconds]);
    ($this->importChapters)();
    ($this->importVerses)()->assertStatus(202)->assertJsonStructure(['message', 'log_id']);

    $log = ImportLog::latest('id')->first();
    expect($log->status)->toBe(ImportStatus::COMPLETED)
        ->and($log->done_parts)->toBe([1, 2, 9, 95])
        ->and($log->new_count)->toBe(8)
        ->and($log->issues)->toBe([])
        // The Bismillah is a verse in chapter 1 only.
        ->and(QuranVerse::where('number_in_chapter', 1)->orderBy('id')->pluck('text')->all())
        ->toBe([BISMILLAH, 'الٓمٓ', 'بَرَآءَةٌ مِّنَ ٱللَّهِ', 'وَٱلتِّينِ']);

    $verse = QuranVerse::with('allTranslations')->find(21);
    expect($verse->only('quran_chapter_id', 'number_in_chapter', 'sajda'))->toBe(['quran_chapter_id' => 2, 'number_in_chapter' => 2, 'sajda' => 2])
        ->and($verse->allTranslations->pluck('text', 'lang')->sortKeys()->all())->toBe(['en' => 'en 2:2', 'hi' => 'hi 2:2', 'ml' => 'ml 2:2']);

    $this->get(route('cms.import-logs.index'))->assertOk()->assertSee('4 of 4 chapters done')->assertSee('View the verses');
})->with([240, 0]);

it('imports one chapter again without touching its switches', function () {
    ($this->importChapters)();
    ($this->importVerses)(2)->assertStatus(202)->assertJson(['message' => 'Import started: 2. Al-Baqara']);
    expect(QuranVerse::count())->toBe(2);

    QuranVerse::whereKey(21)->update(['text' => 'Edited', 'is_active' => false]);
    QuranVerseTranslation::where(['quran_verse_id' => 21, 'lang' => 'en'])->update(['text' => 'Edited', 'is_active' => false]);
    ($this->importVerses)(2)->assertStatus(202);

    $translation = QuranVerseTranslation::firstWhere(['quran_verse_id' => 21, 'lang' => 'en']);
    expect(QuranVerse::find(21)->only('text', 'is_active'))->toBe(['text' => 'ar 2:2', 'is_active' => false])
        ->and($translation->only('text', 'is_active'))->toBe(['text' => 'en 2:2', 'is_active' => false])
        ->and(ImportLog::latest('id')->first()->only('new_count', 'updated_count'))->toBe(['new_count' => 0, 'updated_count' => 2]);
});

it('imports only the chosen languages', function () {
    ($this->importChapters)();
    ($this->importVerses)(2, ['languages' => ['hi']])->assertStatus(202);
    Http::assertSent(fn($request) => str_ends_with($request->url(), '/surah/2/editions/quran-uthmani,hi.hindi'));

    // New verses get their Arabic text anyway.
    expect(QuranVerse::pluck('text')->all())->toBe(['الٓمٓ', 'ar 2:2'])
        ->and(ImportLog::latest('id')->first()->languages)->toBe(['hi']);

    // Existing texts change only when their language is chosen.
    ($this->importVerses)(2);
    QuranVerse::whereKey(21)->update(['text' => 'Edited']);
    QuranVerseTranslation::where('quran_verse_id', 21)->update(['text' => 'Edited']);
    ($this->importVerses)(2, ['languages' => ['ml']])->assertStatus(202);

    expect(QuranVerse::find(21)->text)->toBe('Edited')
        ->and(QuranVerseTranslation::where('quran_verse_id', 21)->orderBy('lang')->pluck('text', 'lang')->all())
        ->toBe(['en' => 'Edited', 'hi' => 'Edited', 'ml' => 'ml 2:2']);

    ($this->importVerses)(2, ['languages' => ['ar']])->assertStatus(202);
    expect(QuranVerse::find(21)->text)->toBe('ar 2:2');
});

it('refuses an empty or unknown choice of languages, and keeps the choice for the next try', function () {
    ($this->importChapters)();
    ($this->importVerses)(2, ['languages' => ''])->assertStatus(422)->assertJsonValidationErrors('languages');
    ($this->importVerses)(2, ['languages' => ['fr']])->assertStatus(422)->assertJsonValidationErrors('languages.0');

    $this->answers[2] = Http::response([], 500);
    ($this->importVerses)(2, ['languages' => ['ml']])->assertStatus(202);

    $this->get(route('cms.import-logs.index'))->assertOk()->assertSee('Languages: Malayalam')
        ->assertSee('data-choice="' . e(json_encode(['chapter_id' => 2, 'languages' => ['ml']])) . '"', false);
});

it('keeps the other chapters when some fail, and notes a missing translation', function () {
    ($this->importChapters)();
    $this->answers[2]  = Http::response([], 500);
    $this->answers[9]  = Http::response(quranAnswer(9, 'one', ['quran-uthmani' => ['Only one verse']]));
    $this->answers[95] = Http::response(quranAnswer(95, 'one', ['hi.hindi' => ['hi 95:1']]));
    ($this->importVerses)();

    $log = ImportLog::latest('id')->first();
    expect($log->status)->toBe(ImportStatus::PARTIAL)
        ->and($log->failed_parts)->toBe([2, 9])
        ->and(QuranVerse::distinct()->pluck('quran_chapter_id')->all())->toBe([1, 95])
        ->and(collect($log->issues)->pluck('refs')->all())->toBe([['2'], ['9'], ['95']])
        ->and($log->issues[1]['reason'])->toContain('1 Arabic verses instead of 2')
        ->and($log->issues[2]['reason'])->toContain('Hindi');

    $this->get(route('cms.import-logs.index'))->assertSee('Import verses again');
    $this->get(route('cms.quran-chapters.index'))->assertOk()->assertSee('0 of 2');
});

it('needs chapters first, and refuses a second start', function () {
    ($this->importVerses)()->assertStatus(422)->assertJsonValidationErrors('chapter_id');
    ($this->importChapters)();
    ($this->importVerses)(50)->assertStatus(422)->assertJsonValidationErrors('chapter_id');

    ImportLog::create(['type' => 'quran_verses', 'source' => 'alquran', 'title' => 'All chapters', 'status' => 'running', 'started_at' => now()]);
    ($this->importVerses)(2)->assertStatus(422);
    expect(QuranVerse::count())->toBe(0);
});

it('answers with an error when the source is down', function () {
    Http::swap(new \Illuminate\Http\Client\Factory());
    Http::fake(['*' => Http::response([], 503)]);

    ($this->importChapters)()->assertStatus(500)->assertJson(['status' => false]);
    expect(ImportLog::sole()->status)->toBe(ImportStatus::FAILED)->and(QuranChapter::count())->toBe(0);
});

it('needs the update permissions to import', function () {
    $user = User::factory()->create(['role' => 'Hadith Admin']);
    $user->assignRole('Hadith Admin');
    $this->actingAs($user);

    ($this->importChapters)()->assertForbidden();
    ($this->importVerses)()->assertForbidden();
});
