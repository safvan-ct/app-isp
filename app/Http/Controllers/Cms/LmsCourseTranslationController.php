<?php
namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\LmsCourseTranslation\StoreRequest;
use App\Models\LmsCourseTranslation;
use App\Repository\Lms\LmsCourseTranslationInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;

class LmsCourseTranslationController extends Controller implements HasMiddleware
{
    public function __construct(
        protected LmsCourseTranslationInterface $courseTranslationRepository,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view courses'), only: ['index']),
            new Middleware(PermissionMiddleware::using('store courses'), only: ['store']),
            new Middleware(PermissionMiddleware::using('update courses'), only: ['update']),
            new Middleware(PermissionMiddleware::using('active courses'), only: ['status']),
        ];
    }

    public function index(string | int $course_id): View
    {
        $course      = $this->courseTranslationRepository->getCourse($course_id);
        $instructors = $this->courseTranslationRepository->getInstructors();

        return view('cms.lms.translations', compact('course', 'instructors'));
    }

    public function store(StoreRequest $request): JsonResponse
    {
        try {
            $this->courseTranslationRepository->store($request->validated());
            return response()->json(['message' => 'Translation created successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update(StoreRequest $request, LmsCourseTranslation $courseTranslation): JsonResponse
    {
        try {
            $this->courseTranslationRepository->update($request->validated(), $courseTranslation);
            return response()->json(['message' => 'Translation updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function status(LmsCourseTranslation $courseTranslation): JsonResponse
    {
        try {
            $this->courseTranslationRepository->status($courseTranslation);
            return response()->json(['message' => 'Translation status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
