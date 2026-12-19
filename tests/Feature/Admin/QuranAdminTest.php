<?php

use App\Models\QuranChapter;
use App\Models\QuranChapterTranslation;
use App\Models\QuranVerse;
use App\Models\QuranVerseTranslation;

beforeEach(function () {
    $this->admin   = actingAsDeveloper();
    $this->chapter = QuranChapter::create(['slug' => 'al-fatihah', 'name' => 'Al-Fatihah', 'revelation' => 'Meccan', 'no_of_verses' => 7]);
    $this->verse   = QuranVerse::create(['quran_chapter_id' => $this->chapter->id, 'number_in_chapter' => 1, 'text' => 'ayah', 'juz' => 1, 'manzil' => 1]);
});

it('updates a quran chapter and toggles its status', function () {
    $this->putJson(route('admin.quran-chapters.update', $this->chapter->id), ['name' => 'New name'])->assertOk()->assertJsonStructure(['message']);
    $this->patchJson(route('admin.quran-chapters.status', $this->chapter->id))->assertOk();

    expect($this->chapter->refresh()->name)->toBe('New name')
        ->and((bool) $this->chapter->is_active)->toBeFalse();
});

it('updates a quran verse and toggles its status', function () {
    $this->putJson(route('admin.quran-verses.update', $this->verse->id), ['text' => 'new'])->assertOk();
    $this->patchJson(route('admin.quran-verses.status', $this->verse->id))->assertOk();

    expect($this->verse->refresh()->text)->toBe('new')
        ->and((bool) $this->verse->is_active)->toBeFalse();
});

it('updates a quran verse translation and toggles its status', function () {
    $translation = QuranVerseTranslation::create([
        'quran_chapter_id' => $this->chapter->id, 'quran_verse_id' => $this->verse->id, 'number_in_chapter' => 1,
        'lang' => 'en', 'text' => 'old', 'created_by' => $this->admin->id,
    ]);

    $this->putJson(route('admin.quran-verse-translations.update', $translation->id), ['text' => 'new'])->assertOk();
    $this->patchJson(route('admin.quran-verse-translations.status', $translation->id))->assertOk();

    expect($translation->refresh()->text)->toBe('new')
        ->and((bool) $translation->is_active)->toBeFalse();
});

it('toggles a quran chapter translation status', function () {
    $translation = QuranChapterTranslation::create([
        'quran_chapter_id' => $this->chapter->id, 'lang' => 'en', 'name' => 'Opening', 'created_by' => $this->admin->id,
    ]);

    $this->patchJson(route('admin.quran-chapter-translations.status', $translation->id))->assertOk();

    expect((bool) $translation->refresh()->is_active)->toBeFalse();
});

it('saves both names of a quran chapter translation', function () {
    $data = ['quran_chapter_id' => $this->chapter->id, 'lang' => 'en', 'name' => 'Al-Faatiha', 'name_tr' => 'The Opening'];
    $this->post(route('admin.quran-chapter-translations.store'), $data)->assertSessionHas('success');

    $translation = QuranChapterTranslation::sole();
    expect($translation->name_tr)->toBe('The Opening')->and($translation->created_by)->toBe($this->admin->id);

    $this->put(route('admin.quran-chapter-translations.update', $translation->id), ['name_tr' => 'Opening'] + $data)->assertSessionHas('success');
    expect($translation->refresh()->name_tr)->toBe('Opening');
});
