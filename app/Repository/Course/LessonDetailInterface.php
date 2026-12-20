<?php
namespace App\Repository\Course;

use App\Models\Lesson;
use App\Models\LessonQuestion;
use App\Models\LessonReference;
use App\Models\LessonReferenceHadith;
use App\Models\LessonReferenceQuran;
use Illuminate\Support\Collection;

/** Everything inside one lesson: its languages, references and quiz. */
interface LessonDetailInterface
{
    public function getForEditor(Lesson $lesson): Lesson;

    // Languages
    public function saveLanguage(Lesson $lesson, string $lang, array $data): void;

    /** What must still be written before this language can go online. */
    public function missingForPublish(Lesson $lesson, string $lang): array;

    public function publish(Lesson $lesson, string $lang, int $userId): void;

    public function unpublish(Lesson $lesson, string $lang): void;

    // References
    public function storeReference(Lesson $lesson, array $data): LessonReference;

    public function updateReference(array $data, LessonReference $reference): bool;

    public function destroyReference(LessonReference $reference): bool;

    public function storeQuranReference(LessonReference $reference, array $data): LessonReferenceQuran;

    public function destroyQuranReference(LessonReferenceQuran $quran): bool;

    public function storeHadithReference(LessonReference $reference, int $hadithId): LessonReferenceHadith;

    public function destroyHadithReference(LessonReferenceHadith $hadith): bool;

    /**
     * The verses of Quran references, by the id of the reference.
     *
     * @param Collection<int, LessonReferenceQuran> $references
     */
    public function versesOf(Collection $references): Collection;

    // Quiz
    public function storeQuestion(Lesson $lesson, array $data): LessonQuestion;

    public function updateQuestion(array $data, LessonQuestion $question): void;

    public function destroyQuestion(LessonQuestion $question): bool;

    // Search
    /** By address ("2:255", "al-baqara 255") or by words of a translation. */
    public function searchQuran(string $text, int $limit = 20): Collection;

    /** By number ("bukhari 8") or by words of the translation. Bukhari and Muslim come first. */
    public function searchHadith(string $text, int $limit = 20): Collection;
}
