<?php

use App\Models\LmsCourse;
use App\Models\LmsLesson;
use App\Models\User;

beforeEach(function () {
    actingAsDeveloper();

    $this->chapter = LmsCourse::create(['slug' => 'islam', 'type' => 'beginner', 'status' => true])
        ->chapters()->create(['slug' => 'intro', 'status' => true]);

    // A lesson with texts in the given languages, all to review
    $this->lesson = function (string $slug, array $notes) {
        $lesson = $this->chapter->lessons()->create(['slug' => $slug, 'status' => true]);
        foreach ($notes as $lang => $text) {
            $lesson->allTranslations()->create(['lang' => $lang, 'title' => "$slug $lang", 'status' => false]);
            $lesson->allContents()->create(['lang' => $lang, 'notes' => $text, 'status' => false]);
        }

        return $lesson;
    };

    $this->state = fn(LmsLesson $lesson, string $lang) => $lesson->fresh(['allTranslations', 'allContents'])->state($lang)->value;
});

it('publishes only the chosen languages of the given lessons', function () {
    $first  = ($this->lesson)('first', ['en' => '<p>A</p>', 'ml' => '<p>B</p>']);
    $second = ($this->lesson)('second', ['en' => '<p>C</p>']);
    $other  = ($this->lesson)('other', ['en' => '<p>D</p>']);

    $this->patchJson(route('cms.lessons.publish'), ['lesson_ids' => [$first->id, $second->id], 'languages' => ['en']])
        ->assertOk()->assertJson(['published' => 2, 'left_out' => 0, 'message' => '2 languages published']);

    expect(($this->state)($first, 'en'))->toBe('online')
        ->and(($this->state)($first, 'ml'))->toBe('review')
        ->and(($this->state)($second, 'en'))->toBe('online')
        ->and(($this->state)($other, 'en'))->toBe('review')
        ->and($first->allContents()->where('lang', 'en')->value('reviewed_by'))->toBe(auth()->id());
});

it('leaves out a language without notes and one that is not written', function () {
    $empty = ($this->lesson)('empty', ['en' => '<p> </p>']);
    $full  = ($this->lesson)('full', ['en' => '<p>A</p>']);

    $this->patchJson(route('cms.lessons.publish'), ['lesson_ids' => [$empty->id, $full->id], 'languages' => ['en', 'ml']])
        ->assertOk()->assertJson(['published' => 1, 'left_out' => 1]);

    expect(($this->state)($empty, 'en'))->toBe('review')->and(($this->state)($full, 'ml'))->toBe('missing');
});

it('asks for lessons and at least one language', function () {
    $this->patchJson(route('cms.lessons.publish'), ['lesson_ids' => [999], 'languages' => []])
        ->assertJsonValidationErrors(['lesson_ids.0', 'languages']);
});

it('refuses staff who may not publish lessons', function () {
    $lesson = ($this->lesson)('first', ['en' => '<p>A</p>']);
    $user   = User::factory()->create(['role' => 'Quran Staff']);
    $user->assignRole('Quran Staff');
    $this->actingAs($user);

    $this->patchJson(route('cms.lessons.publish'), ['lesson_ids' => [$lesson->id], 'languages' => ['en']])->assertForbidden();
    expect(($this->state)($lesson, 'en'))->toBe('review');
});
