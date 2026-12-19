<?php
namespace App\Services;

use App\Http\Resources\Api\CourseDetailResource;
use App\Http\Resources\Api\CourseListResource;
use App\Repository\Course\CourseInterface;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Pagination\CursorPaginator;

class CourseService
{
    public function __construct(
        protected CourseInterface $courseRepository
    ) {}

    public function getCourses(array $filters, int $perPage = 15): array
    {
        $courses = $this->courseRepository->getPaginatedCoursesWithFilters($filters, $perPage);

        if ($courses instanceof CursorPaginator || $courses instanceof AbstractPaginator) {
            return CourseListResource::collection($courses)->response()->getData(true);
        }

        return [
            'data' => CourseListResource::collection($courses),
        ];
    }

    public function getCourseBySlug(string $slug, string $lang): CourseDetailResource
    {
        $course = $this->courseRepository->getBySlugWithDetails($slug, $lang);

        return new CourseDetailResource($course);
    }
}
