<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\GetLmsCourseDetailsRequest;
use App\Http\Requests\Api\GetLmsCoursesRequest;
use App\Http\Resources\Api\LmsCourseDetailResource;
use App\Services\LmsCourseService;

class LmsCourseController extends Controller
{
    public function __construct(
        protected LmsCourseService $courseService
    ) {}

    public function index(GetLmsCoursesRequest $request): array
    {
        $validated = $request->validated();
        $perPage   = (int) ($validated['per_page'] ?? 15);
        $filters   = array_intersect_key($validated, array_flip(['translation', 'type', 'search', 'all']));

        return $this->courseService->getCourses($filters, $perPage);
    }

    public function show(GetLmsCourseDetailsRequest $request, string $slug): LmsCourseDetailResource
    {
        $validated = $request->validated();
        $lang      = $validated['translation'];

        return $this->courseService->getCourseBySlug($slug, $lang);
    }
}
