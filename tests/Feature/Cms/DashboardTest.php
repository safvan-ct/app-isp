<?php

use App\Models\ImportLog;
use App\Models\QuranChapter;
use App\Models\QuranVerse;
use App\Models\User;

it('shows the numbers with links to their screens', function () {
    actingAsDeveloper();
    $chapter = QuranChapter::create(['slug' => 'one', 'name' => 'One', 'revelation' => 'Meccan', 'no_of_verses' => 1]);
    QuranChapter::create(['slug' => 'two', 'name' => 'Two', 'revelation' => 'Meccan', 'no_of_verses' => 5, 'is_active' => false]);
    QuranVerse::create(['quran_chapter_id' => $chapter->id, 'number_in_chapter' => 1, 'text' => 'a', 'juz' => 1, 'manzil' => 1]);
    createHadithBook(['name' => 'B', 'slug' => 'b'])->collection->update(['available_hadith' => 1234]);
    ImportLog::create(['type' => 'verses', 'source' => 'sunnah', 'title' => 'All collections', 'status' => 'running', 'started_at' => now()]);

    $page = $this->get(route('cms.dashboard'))->assertOk()
        ->assertSeeInOrder(['Quran', '1 hidden', 'All visible', 'Missing Verses', 'chapter to complete', 'Hadiths', '0 of 1,234', 'Lessons Without Content', 'Last Import', 'Running', 'Users', 'Staff']);

    $page->assertSee('data-url="' . route('cms.hadith-books.reset-counts') . '"', false);

    foreach (['quran-chapters', 'quran-verses', 'hadith-collections', 'hadith-books', 'courses', 'import-logs', 'staffs'] as $screen) {
        $page->assertSee('class="stats-card"  href="' . route("cms.{$screen}.index") . '"', false);
    }
});

it('works with an empty database', function () {
    actingAsDeveloper();
    $this->get(route('cms.dashboard'))->assertOk()->assertSee('Never')->assertDontSee('All visible')->assertDontSee('to complete');
});

it('shows only what a role may open', function () {
    actingAsDeveloper();

    foreach (['Quran Staff' => 'Hadiths', 'Hadith Admin' => 'Verse Translations'] as $role => $notForThem) {
        $user = User::factory()->create(['role' => $role]);
        $user->assignRole($role);

        $this->actingAs($user)->get(route('cms.dashboard'))->assertOk()
            ->assertSee('Total Imports')->assertDontSee($notForThem)->assertDontSee('Lessons Without Content')
            ->{$role === 'Hadith Admin' ? 'assertSee' : 'assertDontSee'}('Reset Counts');
    }
});
