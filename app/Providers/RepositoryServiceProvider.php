<?php
namespace App\Providers;

use App\Repository\ApiSecurity\ApiSecurityInterface;
use App\Repository\ApiSecurity\ApiSecurityRepository;
use App\Repository\Lms\LmsChapterInterface;
use App\Repository\Lms\LmsChapterRepository;
use App\Repository\Lms\LmsCourseInterface;
use App\Repository\Lms\LmsCourseRepository;
use App\Repository\Lms\LmsCourseTranslationInterface;
use App\Repository\Lms\LmsCourseTranslationRepository;
use App\Repository\Lms\LmsLessonDetailInterface;
use App\Repository\Lms\LmsLessonDetailRepository;
use App\Repository\Lms\LmsLessonInterface;
use App\Repository\Lms\LmsLessonRepository;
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

        $this->app->bind(LmsCourseInterface::class, LmsCourseRepository::class);
        $this->app->bind(LmsCourseTranslationInterface::class, LmsCourseTranslationRepository::class);
        $this->app->bind(LmsChapterInterface::class, LmsChapterRepository::class);
        $this->app->bind(LmsLessonInterface::class, LmsLessonRepository::class);
        $this->app->bind(LmsLessonDetailInterface::class, LmsLessonDetailRepository::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
