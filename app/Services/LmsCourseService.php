<?php
namespace App\Services;

use App\Http\Resources\Api\LmsCourseDetailResource;
use App\Http\Resources\Api\LmsCourseListResource;
use App\Repository\Lms\LmsCourseInterface;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Pagination\CursorPaginator;

class LmsCourseService
{
    public function __construct(
        protected LmsCourseInterface $courseRepository
    ) {}

    public function getCourses(array $filters, int $perPage = 15): array
    {
        $courses = $this->courseRepository->getPaginatedCoursesWithFilters($filters, $perPage);

        if ($courses instanceof CursorPaginator || $courses instanceof AbstractPaginator) {
            return LmsCourseListResource::collection($courses)->response()->getData(true);
        }

        return [
            'data' => LmsCourseListResource::collection($courses),
        ];
    }

    public function getCourseBySlug(string $slug, string $lang): LmsCourseDetailResource
    {
        $course = $this->courseRepository->getBySlugWithDetails($slug, $lang);

        return new LmsCourseDetailResource($course);
    }
}
