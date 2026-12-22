<?php
namespace App\Http\Controllers\Cms;

use App\Enums\ImportType;
use App\Http\Controllers\Controller;
use App\Http\Requests\LmsCourse\ImportRequest;
use App\Http\Requests\LmsCourse\StoreRequest;
use App\Models\ImportLog;
use App\Models\LmsCourse;
use App\Repository\Lms\LmsCourseInterface;
use App\Services\Lms\LmsLessonFiles;
use App\Services\Lms\LmsLessonImportService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;

class LmsCourseController extends Controller implements HasMiddleware
{
    public function __construct(
        protected LmsCourseInterface $courseRepository,
        protected LmsLessonFiles $lessonFiles,
        protected LmsLessonImportService $importService,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view courses'), only: ['index', 'show']),
            new Middleware(PermissionMiddleware::using('store courses'), only: ['store']),
            new Middleware(PermissionMiddleware::using('update courses'), only: ['update']),
            new Middleware(PermissionMiddleware::using('active courses'), only: ['status']),
            new Middleware(PermissionMiddleware::using('sort courses'), only: ['sort']),
            new Middleware(PermissionMiddleware::using('store lessons'), only: ['import']),
        ];
    }

    public function index(): View
    {
        $types   = $this->courseRepository->getTypes();
        $courses = $this->courseRepository->getList();

        $files   = $this->lessonFiles->summary();
        // A lesson import is logged under the English title of its course
        $lastImports = ImportLog::where('type', ImportType::LESSONS)
            ->selectRaw('title, max(started_at) as last')
            ->groupBy('title')
            ->pluck('last', 'title');

        return view('cms.lms.index', compact('types', 'courses', 'files', 'lastImports'));
    }

    /** The outline: chapters and lessons of one course */
    public function show(LmsCourse $course): View
    {
        $course = $this->courseRepository->getOutline($course);

        return view('cms.lms.show', compact('course'));
    }

    public function store(StoreRequest $request): JsonResponse
    {
        try {
            $this->courseRepository->store($request->validated());
            return response()->json(['message' => 'Course created successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update(StoreRequest $request, LmsCourse $course): JsonResponse
    {
        try {
            $this->courseRepository->update($request->validated(), $course);
            return response()->json(['message' => 'Course updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /** Lessons from the files of one course, as texts to review */
    public function import(ImportRequest $request): JsonResponse
    {
        $result = $this->importService->import($request->validated('course'), $request->boolean('replace'));

        return response()->json($result, $result['status'] ? 200 : 500);
    }

    public function status(LmsCourse $course): JsonResponse
    {
        try {
            $this->courseRepository->status($course);
            return response()->json(['message' => 'Course status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function sort(Request $request): JsonResponse
    {
        try {
            $this->courseRepository->sort($request->all());
            return response()->json(['message' => 'Course sort updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
