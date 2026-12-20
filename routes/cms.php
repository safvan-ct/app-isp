<?php
use App\Http\Controllers\Cms\ApiSecurityController;
use App\Http\Controllers\Cms\LmsCourseController;
use App\Http\Controllers\Cms\LmsCourseTranslationController;
use App\Http\Controllers\Cms\LmsChapterController;
use App\Http\Controllers\Cms\LmsLessonController;
use App\Http\Controllers\Cms\LmsLessonDetailController;
use App\Http\Controllers\Cms\CmsAuthController;
use App\Http\Controllers\Cms\DashboardController;
use App\Http\Controllers\Cms\HadithBookController;
use App\Http\Controllers\Cms\HadithBookTranslationController;
use App\Http\Controllers\Cms\HadithChapterController;
use App\Http\Controllers\Cms\HadithChapterTranslationController;
use App\Http\Controllers\Cms\HadithCollectionController;
use App\Http\Controllers\Cms\HadithCollectionTranslationController;
use App\Http\Controllers\Cms\ImportLogController;
use App\Http\Controllers\Cms\HadithVerseController;
use App\Http\Controllers\Cms\HadithVerseTranslationController;
use App\Http\Controllers\Cms\PermissionController;
use App\Http\Controllers\Cms\QuranChapterController;
use App\Http\Controllers\Cms\QuranChapterTranslationController;
use App\Http\Controllers\Cms\QuranVerseController;
use App\Http\Controllers\Cms\QuranVerseTranslationController;
use App\Http\Controllers\Cms\RoleController;
use App\Http\Controllers\Cms\SettingsController;
use App\Http\Controllers\Cms\StaffController;
use App\Http\Controllers\Cms\UserController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['redirect.authenticated', 'guest'])->prefix('cms')->name('cms.')->group(function () {
    Route::get('login', [CmsAuthController::class, 'create'])->name('login');
    Route::post('login', [CmsAuthController::class, 'store']);
});

Route::prefix('cms')->name('cms.')->middleware(['auth', 'not.customer'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('password.confirm')->group(function () {
        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });
    Route::post('logout', [CmsAuthController::class, 'destroy'])->name('logout');

    // Quran
    Route::post('quran-chapters/import', [QuranChapterController::class, 'import'])->name('quran-chapters.import');
    Route::patch('quran-chapters/status/{quran_chapter}', [QuranChapterController::class, 'status'])->name('quran-chapters.status');
    Route::resource('quran-chapters', QuranChapterController::class)->only('index', 'update');

    Route::get('quran-chapter-translations/dataTable', [QuranChapterTranslationController::class, 'dataTable'])->name('quran-chapter-translations.dataTable');
    Route::get('quran-chapter-translations/{chapter}/{translation?}', [QuranChapterTranslationController::class, 'index'])->name('quran-chapter-translations.index');
    Route::patch('quran-chapter-translations/status/{quran_chapter_translation}', [QuranChapterTranslationController::class, 'status'])->name('quran-chapter-translations.status');
    Route::resource('quran-chapter-translations', QuranChapterTranslationController::class)->only('store', 'update');

    Route::post('quran-verses/import', [QuranVerseController::class, 'import'])->name('quran-verses.import');
    Route::patch('quran-verses/status/{quran_verse}', [QuranVerseController::class, 'status'])->name('quran-verses.status');
    Route::resource('quran-verses', QuranVerseController::class)->only('index', 'update');

    Route::get('quran-verse-translations/{verse}/{translation?}', [QuranVerseTranslationController::class, 'index'])->name('quran-verse-translations.index')->whereNumber(['verse', 'translation']);
    Route::patch('quran-verse-translations/status/{quran_verse_translation}', [QuranVerseTranslationController::class, 'status'])->name('quran-verse-translations.status');
    Route::resource('quran-verse-translations', QuranVerseTranslationController::class)->only('store', 'update');
    // End Quran

    // Hadith
    Route::post('hadith-collections/import', [HadithCollectionController::class, 'import'])->name('hadith-collections.import');
    Route::patch('hadith-collections/status/{hadith_collection}', [HadithCollectionController::class, 'status'])->name('hadith-collections.status');
    Route::resource('hadith-collections', HadithCollectionController::class)->only('index', 'store', 'update', 'destroy');

    Route::get('hadith-collection-translations/{collection}/{translation?}', [HadithCollectionTranslationController::class, 'index'])->name('hadith-collection-translations.index');
    Route::patch('hadith-collection-translations/status/{hadith_collection_translation}', [HadithCollectionTranslationController::class, 'status'])->name('hadith-collection-translations.status');
    Route::resource('hadith-collection-translations', HadithCollectionTranslationController::class)->only('store', 'update');

    Route::get('hadith-books/dataTable', [HadithBookController::class, 'dataTable'])->name('hadith-books.dataTable');
    Route::post('hadith-books/import', [HadithBookController::class, 'import'])->name('hadith-books.import');
    Route::post('hadith-books/reset-counts', [HadithBookController::class, 'resetCounts'])->name('hadith-books.reset-counts');
    Route::patch('hadith-books/status/{hadith_book}', [HadithBookController::class, 'status'])->name('hadith-books.status');
    Route::resource('hadith-books', HadithBookController::class)->only('index', 'update');

    Route::get('hadith-book-translations/dataTable', [HadithBookTranslationController::class, 'dataTable'])->name('hadith-book-translations.dataTable');
    Route::get('hadith-book-translations/{chapter}/{translation?}', [HadithBookTranslationController::class, 'index'])->name('hadith-book-translations.index');
    Route::patch('hadith-book-translations/status/{hadith_book_translation}', [HadithBookTranslationController::class, 'status'])->name('hadith-book-translations.status');
    Route::resource('hadith-book-translations', HadithBookTranslationController::class)->only('store', 'update');

    Route::get('hadith-chapters/dataTable', [HadithChapterController::class, 'dataTable'])->name('hadith-chapters.dataTable');
    Route::post('hadith-chapters/import', [HadithChapterController::class, 'import'])->name('hadith-chapters.import');
    Route::post('hadith-chapters/reset-counts', [HadithChapterController::class, 'resetCounts'])->name('hadith-chapters.reset-counts');
    Route::patch('hadith-chapters/status/{hadith_chapter}', [HadithChapterController::class, 'status'])->name('hadith-chapters.status');
    Route::resource('hadith-chapters', HadithChapterController::class)->only('index', 'update');

    Route::get('hadith-chapter-translations/dataTable', [HadithChapterTranslationController::class, 'dataTable'])->name('hadith-chapter-translations.dataTable');
    Route::get('hadith-chapter-translations/{chapter}/{translation?}', [HadithChapterTranslationController::class, 'index'])->name('hadith-chapter-translations.index');
    Route::patch('hadith-chapter-translations/status/{hadith_chapter_translation}', [HadithChapterTranslationController::class, 'status'])->name('hadith-chapter-translations.status');
    Route::resource('hadith-chapter-translations', HadithChapterTranslationController::class)->only('store', 'update');

    Route::get('hadith-verses/dataTable', [HadithVerseController::class, 'dataTable'])->name('hadith-verses.dataTable');
    Route::get('hadith-verses/chapter/{book}', [HadithVerseController::class, 'chapter'])->name('hadith-verses.chapter');
    Route::post('hadith-verses/import', [HadithVerseController::class, 'import'])->name('hadith-verses.import');
    Route::patch('hadith-verses/status/{hadith_verse}', [HadithVerseController::class, 'status'])->name('hadith-verses.status');
    Route::resource('hadith-verses', HadithVerseController::class)->only('index', 'update');

    Route::get('hadith-verse-translations/dataTable', [HadithVerseTranslationController::class, 'dataTable'])->name('hadith-verse-translations.dataTable');
    Route::get('hadith-verse-translations/{chapter}/{translation?}', [HadithVerseTranslationController::class, 'index'])->name('hadith-verse-translations.index');
    Route::patch('hadith-verse-translations/status/{hadith_verse_translation}', [HadithVerseTranslationController::class, 'status'])->name('hadith-verse-translations.status');
    Route::resource('hadith-verse-translations', HadithVerseTranslationController::class)->only('store', 'update');

    Route::get('import-logs', [ImportLogController::class, 'index'])->name('import-logs.index');
    // End Hadith

    // API Security
    Route::resource('api-security', ApiSecurityController::class)->only('index', 'store', 'destroy')->parameters(['api-security' => 'api_blocked_ip']);

    // Courses (show = the outline with chapters and lessons)
    Route::patch('courses/status/{course}', [LmsCourseController::class, 'status'])->name('courses.status');
    Route::post('courses/import', [LmsCourseController::class, 'import'])->name('courses.import');
    Route::post('courses/sort', [LmsCourseController::class, 'sort'])->name('courses.sort');
    Route::resource('courses', LmsCourseController::class)->only('index', 'show', 'store', 'update');

    // Course Translations
    Route::get('course-translations/dataTable', [LmsCourseTranslationController::class, 'dataTable'])->name('course-translations.dataTable');
    Route::get('course-translations/{course_id}/{translation?}', [LmsCourseTranslationController::class, 'index'])->name('course-translations.index');
    Route::patch('course-translations/status/{course_translation}', [LmsCourseTranslationController::class, 'status'])->name('course-translations.status');
    Route::resource('course-translations', LmsCourseTranslationController::class)->only('store', 'update');

    // Chapters
    Route::get('chapters/{course_id?}', [LmsChapterController::class, 'index'])->name('chapters.index');
    Route::patch('chapters/status/{chapter}', [LmsChapterController::class, 'status'])->name('chapters.status');
    Route::post('chapters/sort', [LmsChapterController::class, 'sort'])->name('chapters.sort');
    Route::resource('chapters', LmsChapterController::class)->only('store', 'update', 'destroy');

    // Lessons
    Route::patch('lessons/status/{lesson}', [LmsLessonController::class, 'status'])->name('lessons.status');
    Route::post('lessons/sort', [LmsLessonController::class, 'sort'])->name('lessons.sort');
    Route::resource('lessons', LmsLessonController::class)->only('index', 'store', 'update', 'destroy');

    // Lesson editor
    Route::controller(LmsLessonDetailController::class)->name('lessons.')->group(function () {
        Route::get('lessons/search/quran', 'searchQuran')->name('search.quran');
        Route::get('lessons/search/hadith', 'searchHadith')->name('search.hadith');
        Route::get('lessons/{lesson}/manage', 'manage')->name('manage');

        Route::prefix('lessons/{lesson}/languages/{lang}')->whereIn('lang', config('app.lesson_languages'))->name('languages.')->group(function () {
            Route::put('/', 'saveLanguage')->name('update');
            Route::patch('publish', 'publish')->name('publish');
            Route::patch('unpublish', 'unpublish')->name('unpublish');
        });

        Route::post('lessons/{lesson}/references', 'storeReference')->name('references.store');
        Route::put('lesson-references/{reference}', 'updateReference')->name('references.update');
        Route::delete('lesson-references/{reference}', 'destroyReference')->name('references.destroy');
        Route::post('lesson-references/{reference}/verses', 'storeQuran')->name('verses.store');
        Route::delete('lesson-verses/{quran}', 'destroyQuran')->name('verses.destroy');
        Route::post('lesson-references/{reference}/hadiths', 'storeHadith')->name('hadiths.store');
        Route::delete('lesson-hadiths/{hadith}', 'destroyHadith')->name('hadiths.destroy');

        Route::post('lessons/{lesson}/questions', 'storeQuestion')->name('questions.store');
        Route::put('lesson-questions/{question}', 'updateQuestion')->name('questions.update');
        Route::delete('lesson-questions/{question}', 'destroyQuestion')->name('questions.destroy');
    });

    Route::get('users/datatable', [UserController::class, 'dataTable'])->name('users.datatable');
    Route::patch('users/{user}/active', [UserController::class, 'status'])->name('users.active');
    Route::resource('users', UserController::class)->except('show', 'create', 'edit');

    Route::get('staffs/datatable', [StaffController::class, 'dataTable'])->name('staffs.datatable');
    Route::patch('staffs/{staff}/active', [StaffController::class, 'status'])->name('staffs.active');
    Route::resource('staffs', StaffController::class)->except('show', 'create', 'edit');

    Route::get('settings/datatable', [SettingsController::class, 'dataTable'])->name('settings.datatable');
    Route::resource('settings', SettingsController::class)->except('show', 'create', 'edit');

    Route::get('roles/datatable', [RoleController::class, 'dataTable'])->name('roles.datatable');
    Route::resource('roles', RoleController::class)->except('show', 'create', 'edit');

    Route::middleware('role:Developer')->group(function () {
        Route::get('permissions/datatable', [PermissionController::class, 'dataTable'])->name('permissions.datatable');
        Route::resource('permissions', PermissionController::class)->except('show', 'create', 'edit');
    });
});
