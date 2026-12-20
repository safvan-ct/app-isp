<?php
use App\Http\Controllers\Cms\ApiSecurityController;
use App\Http\Controllers\Cms\CourseController;
use App\Http\Controllers\Cms\CourseTranslationController;
use App\Http\Controllers\Cms\ChapterController;
use App\Http\Controllers\Cms\ChapterTranslationController;
use App\Http\Controllers\Cms\LessonController;
use App\Http\Controllers\Cms\LessonTranslationController;
use App\Http\Controllers\Cms\LessonDetailController;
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

    // Courses
    Route::get('courses/dataTable', [CourseController::class, 'dataTable'])->name('courses.dataTable');
    Route::patch('courses/status/{course}', [CourseController::class, 'status'])->name('courses.status');
    Route::post('courses/sort', [CourseController::class, 'sort'])->name('courses.sort');
    Route::resource('courses', CourseController::class)->only('index', 'store', 'update');

    // Course Translations
    Route::get('course-translations/dataTable', [CourseTranslationController::class, 'dataTable'])->name('course-translations.dataTable');
    Route::get('course-translations/{course_id}/{translation?}', [CourseTranslationController::class, 'index'])->name('course-translations.index');
    Route::patch('course-translations/status/{course_translation}', [CourseTranslationController::class, 'status'])->name('course-translations.status');
    Route::resource('course-translations', CourseTranslationController::class)->only('store', 'update');

    // Chapters
    Route::get('chapters/dataTable', [ChapterController::class, 'dataTable'])->name('chapters.dataTable');
    Route::get('chapters/{course_id?}', [ChapterController::class, 'index'])->name('chapters.index');
    Route::patch('chapters/status/{chapter}', [ChapterController::class, 'status'])->name('chapters.status');
    Route::post('chapters/sort', [ChapterController::class, 'sort'])->name('chapters.sort');
    Route::resource('chapters', ChapterController::class)->only('store', 'update');

    // Chapter Translations
    Route::get('chapter-translations/dataTable', [ChapterTranslationController::class, 'dataTable'])->name('chapter-translations.dataTable');
    Route::get('chapter-translations/{chapter_id}/{translation?}', [ChapterTranslationController::class, 'index'])->name('chapter-translations.index');
    Route::patch('chapter-translations/status/{chapter_translation}', [ChapterTranslationController::class, 'status'])->name('chapter-translations.status');
    Route::resource('chapter-translations', ChapterTranslationController::class)->only('store', 'update');

    // Lessons
    Route::get('lessons/dataTable', [LessonController::class, 'dataTable'])->name('lessons.dataTable');
    Route::get('lessons/{chapter_id?}', [LessonController::class, 'index'])->name('lessons.index');
    Route::patch('lessons/status/{lesson}', [LessonController::class, 'status'])->name('lessons.status');
    Route::post('lessons/sort', [LessonController::class, 'sort'])->name('lessons.sort');
    Route::resource('lessons', LessonController::class)->only('store', 'update');

    // Lesson Translations
    Route::get('lesson-translations/dataTable', [LessonTranslationController::class, 'dataTable'])->name('lesson-translations.dataTable');
    Route::get('lesson-translations/{lesson_id}/{translation?}', [LessonTranslationController::class, 'index'])->name('lesson-translations.index');
    Route::patch('lesson-translations/status/{lesson_translation}', [LessonTranslationController::class, 'status'])->name('lesson-translations.status');
    Route::resource('lesson-translations', LessonTranslationController::class)->only('store', 'update');

    // Lesson Details & Content Studio (Contents, References, Quran & Hadith References)
    Route::get('lessons/{lesson_id}/manage', [LessonDetailController::class, 'manage'])->name('lessons.manage');
    Route::get('lessons/{lesson}/references-list', [LessonDetailController::class, 'referencesList'])->name('lessons.references.list');
    Route::get('lessons/hadith-verses/search', [LessonDetailController::class, 'hadithVerses'])->name('lessons.hadith-verses.search');

    // 1. Lesson Contents
    Route::get('lessons/{lesson}/contents/dataTable', [LessonDetailController::class, 'contentDataTable'])->name('lessons.contents.dataTable');
    Route::post('lessons/{lesson}/contents', [LessonDetailController::class, 'storeContent'])->name('lessons.contents.store');
    Route::put('lessons/{lesson}/contents/{content}', [LessonDetailController::class, 'updateContent'])->name('lessons.contents.update');
    Route::patch('lessons/{lesson}/contents/{content}/status', [LessonDetailController::class, 'statusContent'])->name('lessons.contents.status');
    Route::delete('lessons/{lesson}/contents/{content}', [LessonDetailController::class, 'deleteContent'])->name('lessons.contents.destroy');

    // 2. Lesson References (General)
    Route::get('lessons/{lesson}/references/dataTable', [LessonDetailController::class, 'referenceDataTable'])->name('lessons.references.dataTable');
    Route::post('lessons/{lesson}/references', [LessonDetailController::class, 'storeReference'])->name('lessons.references.store');
    Route::put('lessons/{lesson}/references/{reference}', [LessonDetailController::class, 'updateReference'])->name('lessons.references.update');
    Route::patch('lessons/{lesson}/references/{reference}/status', [LessonDetailController::class, 'statusReference'])->name('lessons.references.status');
    Route::delete('lessons/{lesson}/references/{reference}', [LessonDetailController::class, 'deleteReference'])->name('lessons.references.destroy');

    // 3. Lesson Quran References
    Route::get('lessons/{lesson}/quran-references/dataTable', [LessonDetailController::class, 'quranDataTable'])->name('lessons.quran-references.dataTable');
    Route::post('lessons/{lesson}/quran-references', [LessonDetailController::class, 'storeQuran'])->name('lessons.quran-references.store');
    Route::put('lessons/{lesson}/quran-references/{quran}', [LessonDetailController::class, 'updateQuran'])->name('lessons.quran-references.update');
    Route::patch('lessons/{lesson}/quran-references/{quran}/status', [LessonDetailController::class, 'statusQuran'])->name('lessons.quran-references.status');
    Route::delete('lessons/{lesson}/quran-references/{quran}', [LessonDetailController::class, 'deleteQuran'])->name('lessons.quran-references.destroy');

    // 4. Lesson Hadith References
    Route::get('lessons/{lesson}/hadith-references/dataTable', [LessonDetailController::class, 'hadithDataTable'])->name('lessons.hadith-references.dataTable');
    Route::post('lessons/{lesson}/hadith-references', [LessonDetailController::class, 'storeHadith'])->name('lessons.hadith-references.store');
    Route::put('lessons/{lesson}/hadith-references/{hadith}', [LessonDetailController::class, 'updateHadith'])->name('lessons.hadith-references.update');
    Route::patch('lessons/{lesson}/hadith-references/{hadith}/status', [LessonDetailController::class, 'statusHadith'])->name('lessons.hadith-references.status');
    Route::delete('lessons/{lesson}/hadith-references/{hadith}', [LessonDetailController::class, 'deleteHadith'])->name('lessons.hadith-references.destroy');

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
