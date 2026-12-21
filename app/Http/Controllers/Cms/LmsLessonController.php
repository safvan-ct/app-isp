<?php
namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\LmsLesson\PublishManyRequest;
use App\Http\Requests\LmsLesson\StoreRequest;
use App\Models\LmsLesson;
use App\Repository\Lms\LmsLessonDetailInterface;
use App\Repository\Lms\LmsLessonInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;

class LmsLessonController extends Controller implements HasMiddleware
{
    public function __construct(
        protected LmsLessonInterface $lessonRepository,
        protected LmsLessonDetailInterface $lessonDetailRepository,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view lessons'), only: ['index']),
            new Middleware(PermissionMiddleware::using('store lessons'), only: ['store']),
            new Middleware(PermissionMiddleware::using('update lessons'), only: ['update']),
            new Middleware(PermissionMiddleware::using('active lessons'), only: ['status', 'publishMany']),
            new Middleware(PermissionMiddleware::using('sort lessons'), only: ['sort']),
            new Middleware(PermissionMiddleware::using('delete lessons'), only: ['destroy']),
        ];
    }

    public function index(): View
    {
        $lessons   = $this->lessonRepository->getList();
        $languages = config('app.lesson_languages');

        return view('cms.lms.lesson.index', compact('lessons', 'languages'));
    }

    public function store(StoreRequest $request): JsonResponse
    {
        try {
            $this->lessonRepository->store($request->validated());
            return response()->json(['message' => 'Lesson created successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /** The languages to review of the lessons that the filters of the list show */
    public function publishMany(PublishManyRequest $request): JsonResponse
    {
        try {
            $count = $this->lessonDetailRepository->publishMany(
                $request->validated('lesson_ids'),
                $request->validated('languages'),
                $request->user()->id
            );
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }

        $message = $count['published'] === 1 ? '1 language published' : "{$count['published']} languages published";
        if ($count['left_out']) {
            $message .= ", {$count['left_out']} left out: no title or notes";
        }

        return response()->json(['message' => $message] + $count);
    }

    public function update(StoreRequest $request, LmsLesson $lesson): JsonResponse
    {
        try {
            $this->lessonRepository->update($request->validated(), $lesson);
            return response()->json(['message' => 'Lesson updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function status(LmsLesson $lesson): JsonResponse
    {
        try {
            $this->lessonRepository->status($lesson);
            return response()->json(['message' => 'Lesson status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function sort(Request $request): JsonResponse
    {
        try {
            $this->lessonRepository->sort($request->all());
            return response()->json(['message' => 'Lesson sort updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function destroy(LmsLesson $lesson): JsonResponse
    {
        if ($lesson->isOnline()) {
            return response()->json(['message' => 'This lesson is online. Take it offline first.'], 422);
        }

        try {
            $this->lessonRepository->destroy($lesson);
            return response()->json(['message' => 'Lesson deleted successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
