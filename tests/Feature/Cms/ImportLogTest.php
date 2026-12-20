<?php

use App\Enums\ImportStatus;
use App\Models\HadithCollection;
use App\Models\ImportLog;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Http::preventStrayRequests();
});

it('lists and filters the logs, and shows a cut-off import as stopped', function () {
    actingAsDeveloper();
    $this->postJson(route('cms.hadith-collections.import'), ['type' => 'other'])->assertOk();

    $log = ImportLog::create(['type' => 'books', 'source' => 'sunnah', 'title' => 'Cut off', 'status' => 'running', 'started_at' => now()]);
    expect($log->displayStatus())->toBe(ImportStatus::RUNNING);

    $this->travel(1)->hour();
    expect($log->displayStatus())->toBe(ImportStatus::STOPPED);

    $url = fn(array $filters = []) => route('cms.import-logs.index', $filters);
    $this->get($url())->assertOk()->assertSeeInOrder(['Cut off', 'All collections'])->assertSee(count(glob(database_path('hadees/*.json'))) . ' new');
    $this->get($url(['status' => 'stopped']))->assertSee('Cut off')->assertDontSee('All collections');
    $this->get($url(['status' => 'running']))->assertDontSee('Cut off');
    $this->get($url(['type' => 'collections', 'search' => 'all']))->assertSee('All collections')->assertDontSee('Cut off');
});

it('needs the permission to see the import logs', function () {
    actingAsDeveloper();

    foreach (['Quran Staff', 'Hadith Admin'] as $name) {
        $user = User::factory()->create(['role' => $name]);
        $user->assignRole($name);
        $this->actingAs($user)->get(route('cms.import-logs.index'))->assertOk();
    }

    Role::findByName('Hadith Admin')->revokePermissionTo('view import-logs');
    $this->actingAs($user->fresh())->get(route('cms.import-logs.index'))->assertForbidden();
});

it('starts the import again from the details, with the choice of the log', function () {
    $developer  = actingAsDeveloper();
    $collection = HadithCollection::create(['type' => 'hadith', 'slug' => 'sahih-bukhari', 'name' => 'Sahih Bukhari']);
    ImportLog::create(['type' => 'verses', 'source' => 'hadith', 'title' => 'Sahih Bukhari', 'hadith_collection_id' => $collection->id, 'status' => 'failed', 'started_at' => now()]);
    $url    = route('cms.import-logs.index');
    $choice = json_encode(['type' => 'hadith', 'collection_id' => $collection->id, 'book_id' => null]);

    $this->get($url)->assertOk()
        ->assertSee('data-import="' . route('cms.hadith-verses.import') . '"', false)
        ->assertSee('data-choice="' . e($choice) . '"', false);

    $reader = User::factory()->create(['role' => 'Quran Staff']);
    $reader->assignRole('Quran Staff');
    $this->actingAs($reader)->get($url)->assertOk()->assertDontSee('data-import=', false);

    // Without its collection the log would import everything.
    $collection->delete();
    $this->actingAs($developer)->get($url)->assertOk()->assertSee('Sahih Bukhari')->assertDontSee('data-import=', false);
});
