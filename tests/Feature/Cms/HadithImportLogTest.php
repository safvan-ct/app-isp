<?php

use App\Enums\HadithImportStatus;
use App\Models\HadithImportLog;
use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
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
