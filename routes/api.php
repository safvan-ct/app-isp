<?php

use App\Http\Controllers\Api\LmsCourseController;
use App\Http\Controllers\Api\HadithBookController;
use App\Http\Controllers\Api\HadithChapterController;
use App\Http\Controllers\Api\HadithCollectionController;
use App\Http\Controllers\Api\HadithVerseController;
use App\Http\Controllers\Api\LmsLessonController;
use App\Http\Controllers\Api\QuranChapterController;
use App\Http\Controllers\Api\QuranVerseController;
use App\Http\Middleware\LimitApiTexts;
use App\Http\Middleware\OnlyFromWebsite;
use App\Http\Middleware\WatchApi;
use Illuminate\Support\Facades\Route;

// The browser keeps an answer for 5 minutes. "private": a cache of the server must not, it would skip the checks.
Route::middleware([WatchApi::class, OnlyFromWebsite::class, 'throttle:api', 'cache.headers:private;max_age=300'])->prefix('v1')->group(function () {
    // Quran API Routes
    Route::get('/quran/chapters', [QuranChapterController::class, 'index']);
    Route::get('/quran/chapters/{chapter_slug}/verses', [QuranVerseController::class, 'index'])->middleware(LimitApiTexts::class);
    Route::get('/quran/chapters/{chapter_slug}/verses/{verse_number}', [QuranVerseController::class, 'show'])->whereNumber('verse_number')->middleware(LimitApiTexts::class);

    // Hadith API Routes
    Route::get('/hadith/collections', [HadithCollectionController::class, 'index']);
    Route::get('/hadith/collections/{type}/{collection_slug}/hadiths/{hadees_number}', [HadithVerseController::class, 'showInCollection'])->middleware(LimitApiTexts::class);
    Route::get('/hadith/books', [HadithBookController::class, 'index']);
    Route::get('/hadith/books/{book_slug}/chapters', [HadithChapterController::class, 'index']);
    Route::get('/hadith/books/{book_slug}/chapters/{chapter_slug}/hadiths', [HadithVerseController::class, 'index'])->middleware(LimitApiTexts::class);
    Route::get('/hadith/books/{book_slug}/hadiths', [HadithVerseController::class, 'book'])->middleware(LimitApiTexts::class);
    Route::get('/hadith/books/{book_slug}/hadiths/{hadees_number}', [HadithVerseController::class, 'show'])->middleware(LimitApiTexts::class);

    // Course API Routes
    Route::get('/courses', [LmsCourseController::class, 'index']);
    Route::get('/courses/{slug}', [LmsCourseController::class, 'show']);

    // Lesson API Routes
    Route::get('/lessons/{slug}', [LmsLessonController::class, 'show']);
});
