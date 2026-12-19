<?php

use App\Models\QuranChapter;
use App\Models\QuranChapterTranslation;
use App\Models\QuranVerse;
use App\Models\QuranVerseTranslation;
use App\Models\User;

beforeEach(function () {
    $this->admin   = actingAsDeveloper();
    $this->chapter = QuranChapter::create(['slug' => 'al-fatihah', 'name' => 'Al-Fatihah', 'revelation' => 'Meccan', 'no_of_verses' => 7]);
    $this->verse   = QuranVerse::create(['quran_chapter_id' => $this->chapter->id, 'number_in_chapter' => 1, 'text' => 'ayah', 'juz' => 1, 'manzil' => 1]);
});

it('updates a quran chapter and toggles its status', function () {
    $this->putJson(route('cms.quran-chapters.update', $this->chapter->id), ['name' => 'New name'])->assertOk()->assertJsonStructure(['message']);
    $this->patchJson(route('cms.quran-chapters.status', $this->chapter->id))->assertOk();

    expect($this->chapter->refresh()->name)->toBe('New name')
        ->and((bool) $this->chapter->is_active)->toBeFalse();
});

it('updates a quran verse and toggles its status', function () {
    $this->putJson(route('cms.quran-verses.update', $this->verse->id), ['text' => 'new'])->assertOk();
    $this->patchJson(route('cms.quran-verses.status', $this->verse->id))->assertOk();

    expect($this->verse->refresh()->text)->toBe('new')
        ->and((bool) $this->verse->is_active)->toBeFalse();
});

it('updates a quran verse translation and toggles its status', function () {
    $translation = QuranVerseTranslation::create([
        'quran_chapter_id' => $this->chapter->id, 'quran_verse_id' => $this->verse->id, 'number_in_chapter' => 1,
        'lang' => 'en', 'text' => 'old', 'created_by' => $this->admin->id,
    ]);

    $this->putJson(route('cms.quran-verse-translations.update', $translation->id), ['text' => 'new', 'lang' => 'ml'])->assertRedirect();
    $this->patchJson(route('cms.quran-verse-translations.status', $translation->id))->assertOk();

    // The language stays what it was.
    expect($translation->refresh()->only('text', 'lang'))->toBe(['text' => 'new', 'lang' => 'en'])
        ->and((bool) $translation->is_active)->toBeFalse();
});

it('toggles a quran chapter translation status', function () {
    $translation = QuranChapterTranslation::create([
        'quran_chapter_id' => $this->chapter->id, 'lang' => 'en', 'name' => 'Opening', 'created_by' => $this->admin->id,
    ]);

    $this->patchJson(route('cms.quran-chapter-translations.status', $translation->id))->assertOk();

    expect((bool) $translation->refresh()->is_active)->toBeFalse();
});

it('saves both names of a quran chapter translation', function () {
    $data = ['quran_chapter_id' => $this->chapter->id, 'lang' => 'en', 'name' => 'Al-Faatiha', 'name_tr' => 'The Opening'];
    $this->post(route('cms.quran-chapter-translations.store'), $data)->assertSessionHas('success');

    $translation = QuranChapterTranslation::sole();
    expect($translation->name_tr)->toBe('The Opening')->and($translation->created_by)->toBe($this->admin->id);

    $this->put(route('cms.quran-chapter-translations.update', $translation->id), ['name_tr' => 'Opening'] + $data)->assertSessionHas('success');
    expect($translation->refresh()->name_tr)->toBe('Opening');
});

it('lists and filters the quran chapters', function () {
    QuranChapterTranslation::create(['quran_chapter_id' => $this->chapter->id, 'lang' => 'en', 'name' => 'Opening', 'created_by' => $this->admin->id]);
    QuranChapter::create(['slug' => 'al-baqara', 'name' => 'Second', 'revelation' => 'Medinan', 'no_of_verses' => 286, 'is_active' => false]);

    $url = fn(array $filters = []) => route('cms.quran-chapters.index', $filters);
    $this->get($url())->assertOk()->assertSee('1 of 7')->assertSee('0 of 286')->assertSee('Showing 1 to 2 of 2');
    $this->get($url(['revelation' => 'Medinan']))->assertSee('Second')->assertDontSee('Opening');
    $this->get($url(['search' => 'open']))->assertSee('Opening')->assertDontSee('Second');
    $this->get($url(['status' => 'inactive']))->assertSee('Second')->assertDontSee('Opening');
    $this->get($url(['search' => 'nothing like this']))->assertSee('No chapter matches these filters');
});

it('lists the quran verses with the chosen translation, also when that is switched off', function () {
    foreach (['en' => 'English text', 'ml' => 'Malayalam text'] as $lang => $text) {
        QuranVerseTranslation::create([
            'quran_chapter_id' => $this->chapter->id, 'quran_verse_id' => $this->verse->id, 'number_in_chapter' => 1,
            'lang' => $lang, 'text' => $text, 'is_active' => $lang === 'en', 'created_by' => $this->admin->id,
        ]);
    }

    $url = fn(array $filters = []) => route('cms.quran-verses.index', $filters);
    $this->get($url())->assertOk()->assertSee('ayah')->assertSee('English text')->assertDontSee('Malayalam text');
    $this->get($url(['lang' => 'ml']))->assertSee('Malayalam text')->assertSee('Malayalam text hidden')
        ->assertSee(route('cms.quran-verse-translations.index', $this->verse->id));
    $this->get($url(['lang' => 'hi']))->assertSee('No Hindi text');
    $this->get($url(['search' => '2']))->assertSee('No verse matches these filters');
    $this->get($url(['chapter_id' => $this->chapter->id, 'search' => 'english']))->assertSee('Showing 1 to 1 of 1');
});

it('shows every translation of a verse, and adds a missing one', function () {
    $url  = route('cms.quran-verse-translations.index', $this->verse->id);
    $data = ['quran_verse_id' => $this->verse->id, 'text' => 'Hindi words'];
    QuranVerseTranslation::create([
        'quran_chapter_id' => $this->chapter->id, 'quran_verse_id' => $this->verse->id, 'number_in_chapter' => 1,
        'lang' => 'en', 'text' => 'English words', 'created_by' => $this->admin->id,
    ]);

    $this->postJson(route('cms.quran-verse-translations.store'), ['lang' => 'ar'] + $data)->assertJsonValidationErrors('lang');
    $this->post(route('cms.quran-verse-translations.store'), ['lang' => 'hi'] + $data)->assertRedirect($url)->assertSessionHas('success');

    $translation = QuranVerseTranslation::firstWhere('lang', 'hi');
    expect($translation->only('quran_chapter_id', 'number_in_chapter', 'created_by'))
        ->toBe(['quran_chapter_id' => $this->chapter->id, 'number_in_chapter' => 1, 'created_by' => $this->admin->id]);

    $this->get($url)->assertOk()->assertSee('ayah')->assertSee('English words')->assertSee('Hindi words')
        ->assertSee('<option value="ml"', false)->assertDontSee('<option value="hi"', false);
    $this->get(route('cms.quran-verse-translations.index', [$this->verse->id, $translation->id]))->assertOk()->assertSee('Edit Translation');
    $this->get(route('cms.quran-verse-translations.index', [$this->verse->id, 999]))->assertNotFound();
});

it('needs the permissions for the translations of a verse', function () {
    $user = User::factory()->create(['role' => 'Hadith Admin']);
    $user->assignRole('Hadith Admin');
    $this->actingAs($user)->get(route('cms.quran-verse-translations.index', $this->verse->id))->assertForbidden();
    $this->postJson(route('cms.quran-verse-translations.store'))->assertForbidden();

    $user = User::factory()->create(['role' => 'Quran Staff']);
    $user->assignRole('Quran Staff');
    $this->actingAs($user)->get(route('cms.quran-verse-translations.index', $this->verse->id))->assertOk();
});
