<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\GetCourseDetailsRequest;
use App\Http\Requests\Api\GetCoursesRequest;
use App\Http\Resources\Api\CourseDetailResource;
use App\Services\CourseService;

class CourseController extends Controller
{
    public function __construct(
        protected CourseService $courseService
    ) {}

    public function index(GetCoursesRequest $request): array
    {
        $validated = $request->validated();
        $perPage   = (int) ($validated['per_page'] ?? 15);
        $filters   = array_intersect_key($validated, array_flip(['translation', 'type', 'search', 'all', 'active']));

        return $this->courseService->getCourses($filters, $perPage);
    }

    public function show(GetCourseDetailsRequest $request, string $slug): CourseDetailResource
    {
        $validated = $request->validated();
        $lang      = $validated['translation'];

        return $this->courseService->getCourseBySlug($slug, $lang);
    }
}
