<?php
namespace App\Repository\Lms;

use App\Models\LmsLesson;
use App\Models\LmsLessonQuestion;
use App\Models\LmsLessonReference;
use App\Models\LmsLessonReferenceHadith;
use App\Models\LmsLessonReferenceQuran;
use Illuminate\Support\Collection;

/** Everything inside one lesson: its languages, references and quiz. */
interface LmsLessonDetailInterface
{
    public function getForEditor(LmsLesson $lesson): LmsLesson;

    // Languages
    public function saveLanguage(LmsLesson $lesson, string $lang, array $data): void;

    /** What must still be written before this language can go online. */
    public function missingForPublish(LmsLesson $lesson, string $lang): array;

    public function publish(LmsLesson $lesson, string $lang, int $userId): void;

    /**
     * Publishes the given languages of the lessons where they are to review and have a title and notes.
     *
     * @return array{published:int, left_out:int}
     */
    public function publishMany(array $lessonIds, array $languages, int $userId): array;

    public function unpublish(LmsLesson $lesson, string $lang): void;

    // References
    public function storeReference(LmsLesson $lesson, array $data): LmsLessonReference;

    public function updateReference(array $data, LmsLessonReference $reference): bool;

    public function destroyReference(LmsLessonReference $reference): bool;

    public function storeQuranReference(LmsLessonReference $reference, array $data): LmsLessonReferenceQuran;

    public function destroyQuranReference(LmsLessonReferenceQuran $quran): bool;

    public function storeHadithReference(LmsLessonReference $reference, int $hadithId): LmsLessonReferenceHadith;

    public function destroyHadithReference(LmsLessonReferenceHadith $hadith): bool;

    /**
     * The verses of Quran references, by the id of the reference.
     *
     * @param Collection<int, LmsLessonReferenceQuran> $references
     */
    public function versesOf(Collection $references): Collection;

    // Quiz
    public function storeQuestion(LmsLesson $lesson, array $data): LmsLessonQuestion;

    public function updateQuestion(array $data, LmsLessonQuestion $question): void;

    public function destroyQuestion(LmsLessonQuestion $question): bool;

    // Search
    /** By address ("2:255", "al-baqara 255") or by words of a translation. */
    public function searchQuran(string $text, int $limit = 20): Collection;

    /** By number ("bukhari 8") or by words of the translation. Bukhari and Muslim come first. */
    public function searchHadith(string $text, int $limit = 20): Collection;
}
