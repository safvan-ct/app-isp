<?php
namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\LmsChapter\StoreRequest;
use App\Models\LmsChapter;
use App\Repository\Lms\LmsChapterInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;

class LmsChapterController extends Controller implements HasMiddleware
{
    public function __construct(
        protected LmsChapterInterface $chapterRepository,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view chapters'), only: ['index']),
            new Middleware(PermissionMiddleware::using('store chapters'), only: ['store']),
            new Middleware(PermissionMiddleware::using('update chapters'), only: ['update']),
            new Middleware(PermissionMiddleware::using('active chapters'), only: ['status']),
            new Middleware(PermissionMiddleware::using('sort chapters'), only: ['sort']),
            new Middleware(PermissionMiddleware::using('delete chapters'), only: ['destroy']),
        ];
    }

    /** Chapters are part of the course outline. Old links end up there. */
    public function index(?string $course_id = null): RedirectResponse
    {
        return $course_id ? redirect()->route('cms.courses.show', $course_id) : redirect()->route('cms.courses.index');
    }

    public function store(StoreRequest $request): JsonResponse
    {
        try {
            $this->chapterRepository->store($request->validated());
            return response()->json(['message' => 'Chapter created successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update(StoreRequest $request, LmsChapter $chapter): JsonResponse
    {
        try {
            $this->chapterRepository->update($request->validated(), $chapter);
            return response()->json(['message' => 'Chapter updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function status(LmsChapter $chapter): JsonResponse
    {
        try {
            $this->chapterRepository->status($chapter);
            return response()->json(['message' => 'Chapter status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function sort(Request $request): JsonResponse
    {
        try {
            $this->chapterRepository->sort($request->all());
            return response()->json(['message' => 'Chapter sort updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function destroy(LmsChapter $chapter): JsonResponse
    {
        if ($this->chapterRepository->hasOnlineLesson($chapter)) {
            return response()->json(['message' => 'A lesson of this chapter is online. Take it offline first.'], 422);
        }

        try {
            $this->chapterRepository->destroy($chapter);
            return response()->json(['message' => 'Chapter deleted successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
