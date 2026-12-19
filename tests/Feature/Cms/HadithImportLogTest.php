<?php

use App\Enums\HadithImportStatus;
use App\Models\HadithChapter;
use App\Models\HadithImportLog;
use App\Models\User;
use App\Services\HadithVerseImportService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    config([
        'services.hadith.api_key' => 'secret-key',
        'services.hadith.hadith'  => 'https://hadithapi.test/hadiths/?apiKey={api_key}',
    ]);
});

/** Two pages of hadiths of book 1, chapter 5. */
function fakeHadithPages(array $brokenPages = []): void
{
    Http::swap(new Illuminate\Http\Client\Factory);
    Http::fake(function ($request) use ($brokenPages) {
        $page = (int) $request->data()['page'];
        if (in_array($page, $brokenPages)) {
            throw new ConnectionException("Timeout for {$request->url()}");
        }

        $hadith = fn(int $id, ?string $english) => [
            'id' => $id, 'hadithNumber' => (string) $id, 'hadithArabic' => 'نص', 'hadithEnglish' => $english,
            'status' => 'Sahih', 'book' => ['id' => 1], 'chapter' => ['id' => 5, 'chapterNumber' => '1'],
        ];

        return Http::response(['hadiths' => ['last_page' => 2, 'data' => $page === 1
                ? [$hadith(1, 'One'), $hadith(2, null), $hadith(3, null)]
                : [$hadith(4, 'Four')]]]);
    });
}

function lastImportLog(): HadithImportLog
{
    return HadithImportLog::latest('id')->firstOrFail();
}

it('logs a paged import, groups its notes and continues with the missing pages only', function () {
    actingAsDeveloper();
    $book = createHadithBook(['name' => 'Revelation', 'slug' => 'b1']);
    HadithChapter::forceCreate(['id' => 5, 'hadith_book_id' => $book->id, 'chapter_number' => 1, 'slug' => 'c1', 'name' => 'C1']);
    $service = app(HadithVerseImportService::class);

    fakeHadithPages(brokenPages: [2]);
    expect($service->importVerses(1)['status'])->toBeFalse()
        ->and(lastImportLog()->only('title', 'status', 'done_parts', 'failed_parts', 'new_count'))
        ->toBe(['title' => 'Collection: Revelation', 'status' => HadithImportStatus::PARTIAL, 'done_parts' => [1], 'failed_parts' => [2], 'new_count' => 3])
        ->and(lastImportLog()->issues[0])->toBe(['reason' => 'No English text.', 'unit' => 'hadith', 'count' => 2, 'refs' => ['2', '3']])
        ->and(json_encode(lastImportLog()->getAttributes()))->toContain('apiKey=***')->not->toContain('secret-key');

    fakeHadithPages();
    expect($service->importVerses(1)['status'])->toBeTrue()
        ->and(lastImportLog()->only('status', 'done_parts', 'failed_parts', 'new_count'))
        ->toBe(['status' => HadithImportStatus::COMPLETED, 'done_parts' => [1, 2], 'failed_parts' => [], 'new_count' => 1]);

    expect($service->importVerses(1)['message'])->toContain('already fully imported')
        ->and(HadithImportLog::count())->toBe(2)
        ->and($service->importVerses(1, force: true)['updated_count'])->toBe(4);

    $book->delete();
    expect(lastImportLog()->only('title', 'hadith_book_id'))->toBe(['title' => 'Collection: Revelation', 'hadith_book_id' => null]);
});

it('lists and filters the logs, and shows a cut-off import as stopped', function () {
    actingAsDeveloper();
    $this->postJson(route('cms.hadith-collections.import'), ['type' => 'other'])->assertOk();

    $log = HadithImportLog::create(['type' => 'books', 'source' => 'sunnah', 'title' => 'Cut off', 'status' => 'running', 'started_at' => now()]);
    expect($log->displayStatus())->toBe(HadithImportStatus::RUNNING);

    $this->travel(1)->hour();
    expect($log->displayStatus())->toBe(HadithImportStatus::STOPPED);

    $url = fn(array $filters = []) => route('cms.hadith-import-logs.index', $filters);
    $this->get($url())->assertOk()->assertSeeInOrder(['Cut off', 'All collections'])->assertSee('10 new');
    $this->get($url(['status' => 'stopped']))->assertSee('Cut off')->assertDontSee('All collections');
    $this->get($url(['status' => 'running']))->assertDontSee('Cut off');
    $this->get($url(['type' => 'collections', 'search' => 'all']))->assertSee('All collections')->assertDontSee('Cut off');
});

it('needs the permission to see the import logs', function () {
    actingAsDeveloper();

    foreach (['Quran Staff' => 403, 'Hadith Admin' => 200] as $role => $status) {
        $user = User::factory()->create(['role' => $role]);
        $user->assignRole($role);
        $this->actingAs($user)->get(route('cms.hadith-import-logs.index'))->assertStatus($status);
    }
});
