<?php

use App\Models\LmsChapter;
use App\Models\LmsCourse;
use App\Models\LmsInstructor;
use App\Models\LmsLesson;

beforeEach(function () {
    $author       = LmsInstructor::create(['name' => 'Abu Bakr', 'certification' => 'PhD']);
    $this->course = LmsCourse::create(['slug' => 'fiqh', 'type' => 'beginner', 'sort' => 1, 'status' => true]);
    $this->course->allTranslations()->createMany([
        ['lang' => 'en', 'title' => 'Fiqh', 'key_points' => ['a'], 'author_id' => $author->id],
        ['lang' => 'ar', 'title' => 'فقه'],
    ]);

    $chapter = LmsChapter::create(['course_id' => $this->course->id, 'slug' => 'salah', 'sort' => 1, 'status' => true]);
    $chapter->allTranslations()->create(['lang' => 'en', 'title' => 'Salah']);

    $this->lesson = LmsLesson::create(['chapter_id' => $chapter->id, 'slug' => 'wudu', 'sort' => 1, 'status' => true]);
    $this->lesson->allTranslations()->create(['lang' => 'en', 'title' => 'Wudu']);
    $this->lesson->allContents()->create(['lang' => 'en', 'notes' => 'notes', 'key_notes' => [['title' => 't', 'desc' => 'd']]]);
    $this->lesson->allReferences()->create(['title' => 'Ref', 'translations' => [['lang' => 'en', 'text' => 'x']]]);
});

it('lists active courses that have the requested translation', function () {
    LmsCourse::create(['slug' => 'hidden', 'type' => 'beginner', 'status' => false]);
    LmsCourse::create(['slug' => 'untranslated', 'type' => 'beginner', 'status' => true]);

    $this->getJson('/api/v1/courses?translation=en')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'fiqh')
        ->assertJsonPath('data.0.type', 'Beginner')
        ->assertJsonPath('data.0.arabic_title', 'فقه')
        ->assertJsonPath('data.0.translation.chapters_count', 1)
        ->assertJsonPath('data.0.translation.author.abbreviation', 'AB')
        ->assertJsonStructure(['data', 'links', 'meta' => ['next_cursor']]);

    $this->getJson('/api/v1/courses?translation=en&all=1')->assertOk()->assertJsonMissingPath('meta');
});

it('requires a translation and a valid type', function () {
    $this->getJson('/api/v1/courses?type=expert')->assertStatus(422)->assertJsonValidationErrors(['translation', 'type']);
});

it('shows a course with modules and lessons', function () {
    $this->getJson('/api/v1/courses/fiqh?translation=en')
        ->assertOk()
        ->assertJsonPath('data.modules.0.slug', 'salah')
        ->assertJsonPath('data.modules.0.lessons.0.title', 'Wudu')
        ->assertJsonPath('data.translation.key_points', ['a']);

    $this->getJson('/api/v1/courses/none?translation=en')->assertNotFound()->assertJson(['message' => 'Record not found.']);
});

it('shows a lesson with its course, module, content and references', function () {
    $this->getJson('/api/v1/lessons/wudu?translation=en')
        ->assertOk()
        ->assertJsonPath('data.course.slug', 'fiqh')
        ->assertJsonPath('data.module.title', 'Salah')
        ->assertJsonPath('data.content.notes', 'notes')
        ->assertJsonPath('data.references.0.title', 'Ref');

    $this->lesson->update(['status' => false]);
    $this->getJson('/api/v1/lessons/wudu?translation=en')->assertNotFound();
    $this->getJson('/api/v1/lessons/wudu')->assertStatus(422);
});
