<?php
namespace App\Services;

use App\Http\Resources\Api\LmsLessonDetailResource;
use App\Repository\Lms\LmsLessonInterface;

class LmsLessonService
{
    public function __construct(
        protected LmsLessonInterface $lessonRepository
    ) {}

    public function getLessonBySlug(string $slug, string $lang): LmsLessonDetailResource
    {
        $lesson = $this->lessonRepository->getBySlugWithDetails($slug, $lang);

        return new LmsLessonDetailResource($lesson);
    }
}
