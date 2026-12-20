<?php
namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\LmsLessonLanguage\StoreRequest as StoreLanguageRequest;
use App\Http\Requests\LmsLessonQuestion\StoreRequest as StoreQuestionRequest;
use App\Http\Requests\LmsLessonReference\StoreRequest as StoreReferenceRequest;
use App\Http\Requests\LmsLessonReferenceHadith\StoreRequest as StoreHadithRequest;
use App\Http\Requests\LmsLessonReferenceQuran\StoreRequest as StoreQuranRequest;
use App\Http\Requests\LmsLessonSearch\SearchRequest;
use App\Models\LmsLesson;
use App\Models\LmsLessonQuestion;
use App\Models\LmsLessonReference;
use App\Models\LmsLessonReferenceHadith;
use App\Models\LmsLessonReferenceQuran;
use App\Repository\Lms\LmsLessonDetailInterface;
use Closure;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;

/** The editor of one lesson. Every change answers with JSON, and the page loads again. */
class LmsLessonDetailController extends Controller implements HasMiddleware
{
    public function __construct(
        protected LmsLessonDetailInterface $lessonDetailRepository,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view lessons'), only: ['manage', 'searchQuran', 'searchHadith']),
            new Middleware(PermissionMiddleware::using('active lessons'), only: ['publish', 'unpublish']),
            new Middleware(PermissionMiddleware::using('update lessons'), only: [
                'saveLanguage',
                'storeReference', 'updateReference', 'destroyReference',
                'storeQuran', 'destroyQuran', 'storeHadith', 'destroyHadith',
                'storeQuestion', 'updateQuestion', 'destroyQuestion',
            ]),
        ];
    }

    public function manage(Request $request, LmsLesson $lesson): View
    {
        $languages = config('app.lesson_languages');
        $lang      = in_array($request->query('lang'), $languages, true) ? $request->query('lang') : $languages[0];
        $lesson    = $this->lessonDetailRepository->getForEditor($lesson);
        $verses    = $this->lessonDetailRepository->versesOf($lesson->allReferences->flatMap->quranReferences);

        return view('cms.lms.lesson.manage', compact('lesson', 'lang', 'languages', 'verses'));
    }

    // ==========================================
    // Languages
    // ==========================================
    public function saveLanguage(StoreLanguageRequest $request, LmsLesson $lesson, string $lang): JsonResponse
    {
        return $this->answer('Lesson saved', fn() => $this->lessonDetailRepository->saveLanguage($lesson, $lang, $request->validated()));
    }

    public function publish(Request $request, LmsLesson $lesson, string $lang): JsonResponse
    {
        $missing = $this->lessonDetailRepository->missingForPublish($lesson, $lang);

        if ($missing) {
            return response()->json(['message' => 'Please write and save ' . implode(' and ', $missing) . ' first.'], 422);
        }

        return $this->answer($this->languageName($lang) . ' is online', fn() => $this->lessonDetailRepository->publish($lesson, $lang, $request->user()->id));
    }

    public function unpublish(LmsLesson $lesson, string $lang): JsonResponse
    {
        return $this->answer($this->languageName($lang) . ' is offline', fn() => $this->lessonDetailRepository->unpublish($lesson, $lang));
    }

    // ==========================================
    // References
    // ==========================================
    public function storeReference(StoreReferenceRequest $request, LmsLesson $lesson): JsonResponse
    {
        return $this->answer('Reference added', fn() => $this->lessonDetailRepository->storeReference($lesson, $request->validated()));
    }

    public function updateReference(StoreReferenceRequest $request, LmsLessonReference $reference): JsonResponse
    {
        return $this->answer('Reference saved', fn() => $this->lessonDetailRepository->updateReference($request->validated(), $reference));
    }

    public function destroyReference(LmsLessonReference $reference): JsonResponse
    {
        return $this->answer('Reference removed', fn() => $this->lessonDetailRepository->destroyReference($reference));
    }

    public function storeQuran(StoreQuranRequest $request, LmsLessonReference $reference): JsonResponse
    {
        return $this->answer('Verse added', fn() => $this->lessonDetailRepository->storeQuranReference($reference, $request->validated()));
    }

    public function destroyQuran(LmsLessonReferenceQuran $quran): JsonResponse
    {
        return $this->answer('Verse removed', fn() => $this->lessonDetailRepository->destroyQuranReference($quran));
    }

    public function storeHadith(StoreHadithRequest $request, LmsLessonReference $reference): JsonResponse
    {
        return $this->answer('Hadith added', fn() => $this->lessonDetailRepository->storeHadithReference($reference, $request->validated('hadith_verse_id')));
    }

    public function destroyHadith(LmsLessonReferenceHadith $hadith): JsonResponse
    {
        return $this->answer('Hadith removed', fn() => $this->lessonDetailRepository->destroyHadithReference($hadith));
    }

    // ==========================================
    // Quiz
    // ==========================================
    public function storeQuestion(StoreQuestionRequest $request, LmsLesson $lesson): JsonResponse
    {
        return $this->answer('Question added', fn() => $this->lessonDetailRepository->storeQuestion($lesson, $request->validated()));
    }

    public function updateQuestion(StoreQuestionRequest $request, LmsLessonQuestion $question): JsonResponse
    {
        return $this->answer('Question saved', fn() => $this->lessonDetailRepository->updateQuestion($request->validated(), $question));
    }

    public function destroyQuestion(LmsLessonQuestion $question): JsonResponse
    {
        return $this->answer('Question removed', fn() => $this->lessonDetailRepository->destroyQuestion($question));
    }

    // ==========================================
    // Search
    // ==========================================
    public function searchQuran(SearchRequest $request): JsonResponse
    {
        return response()->json($this->lessonDetailRepository->searchQuran($request->validated('text'))->map(fn($verse) => [
            'surah_id' => $verse->quran_chapter_id,
            'verse_no' => $verse->number_in_chapter,
            'label'    => $verse->chapter->displayName() . " {$verse->quran_chapter_id}:{$verse->number_in_chapter}",
            'arabic'   => $verse->text,
            'text'     => $verse->translations->firstWhere('lang', 'en')?->text,
        ]));
    }

    public function searchHadith(SearchRequest $request): JsonResponse
    {
        return response()->json($this->lessonDetailRepository->searchHadith($request->validated('text'))->map(fn($hadith) => [
            'hadith_verse_id' => $hadith->id,
            'label'           => $hadith->displayName(),
            'grading'         => $hadith->status,
            'arabic'          => $hadith->text,
            'text'            => $hadith->translations->firstWhere('lang', 'en')?->text,
        ]));
    }

    private function languageName(string $lang): string
    {
        return config("app.languages.{$lang}", $lang);
    }

    private function answer(string $message, Closure $change): JsonResponse
    {
        try {
            $change();

            return response()->json(['message' => $message]);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
