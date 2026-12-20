<?php
namespace App\Providers;

use App\Repository\ApiSecurity\ApiSecurityInterface;
use App\Repository\ApiSecurity\ApiSecurityRepository;
use App\Repository\Course\ChapterInterface;
use App\Repository\Course\ChapterRepository;
use App\Repository\Course\ChapterTranslationInterface;
use App\Repository\Course\ChapterTranslationRepository;
use App\Repository\Course\CourseInterface;
use App\Repository\Course\CourseRepository;
use App\Repository\Course\CourseTranslationInterface;
use App\Repository\Course\CourseTranslationRepository;
use App\Repository\Course\LessonDetailInterface;
use App\Repository\Course\LessonDetailRepository;
use App\Repository\Course\LessonInterface;
use App\Repository\Course\LessonRepository;
use App\Repository\Course\LessonTranslationInterface;
use App\Repository\Course\LessonTranslationRepository;
use App\Repository\Hadith\HadithBookInterface;
use App\Repository\Hadith\HadithBookRepository;
use App\Repository\Hadith\HadithBookTranslationInterface;
use App\Repository\Hadith\HadithBookTranslationRepository;
use App\Repository\Hadith\HadithChapterInterface;
use App\Repository\Hadith\HadithChapterRepository;
use App\Repository\Hadith\HadithChapterTranslationInterface;
use App\Repository\Hadith\HadithChapterTranslationRepository;
use App\Repository\Hadith\HadithCollectionInterface;
use App\Repository\Hadith\HadithCollectionRepository;
use App\Repository\Hadith\HadithCollectionTranslationInterface;
use App\Repository\Hadith\HadithCollectionTranslationRepository;
use App\Repository\ImportLog\ImportLogInterface;
use App\Repository\ImportLog\ImportLogRepository;
use App\Repository\Hadith\HadithVerseInterface;
use App\Repository\Hadith\HadithVerseRepository;
use App\Repository\Hadith\HadithVerseTranslationInterface;
use App\Repository\Hadith\HadithVerseTranslationRepository;
use App\Repository\Permission\PermissionInterface;
use App\Repository\Permission\PermissionRepository;
use App\Repository\Quran\QuranChapterInterface;
use App\Repository\Quran\QuranChapterRepository;
use App\Repository\Quran\QuranChapterTranslationInterface;
use App\Repository\Quran\QuranChapterTranslationRepository;
use App\Repository\Quran\QuranVerseInterface;
use App\Repository\Quran\QuranVerseRepository;
use App\Repository\Quran\QuranVerseTranslationInterface;
use App\Repository\Quran\QuranVerseTranslationRepository;
use App\Repository\Role\RoleInterface;
use App\Repository\Role\RoleRepository;
use App\Repository\Settings\SettingsInterface;
use App\Repository\Settings\SettingsRepository;
use App\Repository\User\UserInterface;
use App\Repository\User\UserRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(SettingsInterface::class, SettingsRepository::class);
        $this->app->bind(UserInterface::class, UserRepository::class);
        $this->app->bind(RoleInterface::class, RoleRepository::class);
        $this->app->bind(PermissionInterface::class, PermissionRepository::class);
        $this->app->bind(ApiSecurityInterface::class, ApiSecurityRepository::class);

        $this->app->bind(QuranChapterInterface::class, QuranChapterRepository::class);
        $this->app->bind(QuranChapterTranslationInterface::class, QuranChapterTranslationRepository::class);
        $this->app->bind(QuranVerseInterface::class, QuranVerseRepository::class);
        $this->app->bind(QuranVerseTranslationInterface::class, QuranVerseTranslationRepository::class);

        $this->app->bind(HadithCollectionInterface::class, HadithCollectionRepository::class);
        $this->app->bind(HadithCollectionTranslationInterface::class, HadithCollectionTranslationRepository::class);
        $this->app->bind(ImportLogInterface::class, ImportLogRepository::class);
        $this->app->bind(HadithBookInterface::class, HadithBookRepository::class);
        $this->app->bind(HadithBookTranslationInterface::class, HadithBookTranslationRepository::class);
        $this->app->bind(HadithChapterInterface::class, HadithChapterRepository::class);
        $this->app->bind(HadithChapterTranslationInterface::class, HadithChapterTranslationRepository::class);
        $this->app->bind(HadithVerseInterface::class, HadithVerseRepository::class);
        $this->app->bind(HadithVerseTranslationInterface::class, HadithVerseTranslationRepository::class);

        $this->app->bind(CourseInterface::class, CourseRepository::class);
        $this->app->bind(CourseTranslationInterface::class, CourseTranslationRepository::class);
        $this->app->bind(ChapterInterface::class, ChapterRepository::class);
        $this->app->bind(ChapterTranslationInterface::class, ChapterTranslationRepository::class);
        $this->app->bind(LessonInterface::class, LessonRepository::class);
        $this->app->bind(LessonTranslationInterface::class, LessonTranslationRepository::class);
        $this->app->bind(LessonDetailInterface::class, LessonDetailRepository::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
